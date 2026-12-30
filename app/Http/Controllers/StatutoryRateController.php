<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\StatutoryRate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StatutoryRateController extends Controller
{
    public function index(): View
    {
        return view('statutory-rates.index', [
            'rates' => StatutoryRate::orderBy('scheme')->orderByDesc('effective_from')->orderBy('wage_from')->get(),
        ]);
    }

    public function create(): View
    {
        return view('statutory-rates.form', ['rate' => new StatutoryRate, 'isEdit' => false]);
    }

    public function store(Request $request): RedirectResponse
    {
        $rate = StatutoryRate::create($this->validated($request));
        $this->audit($request, 'created', $rate);

        return redirect()->route('statutory-rates.index')->with('status', $this->label($rate).' added.');
    }

    public function edit(StatutoryRate $statutoryRate): View
    {
        return view('statutory-rates.form', ['rate' => $statutoryRate, 'isEdit' => true]);
    }

    /**
     * Payroll drafts keep the amounts they were calculated with, so a change only affects new drafts.
     */
    public function update(Request $request, StatutoryRate $statutoryRate): RedirectResponse
    {
        $statutoryRate->update($this->validated($request, $statutoryRate));
        $this->audit($request, 'updated', $statutoryRate);

        return redirect()->route('statutory-rates.index')->with('status', $this->label($statutoryRate).' updated.');
    }

    public function destroy(Request $request, StatutoryRate $statutoryRate): RedirectResponse
    {
        $statutoryRate->delete();
        $this->audit($request, 'deleted', $statutoryRate);

        return redirect()->route('statutory-rates.index')->with('status', $this->label($statutoryRate).' deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?StatutoryRate $current = null): array
    {
        $data = $request->validate([
            'scheme' => ['required', Rule::in(array_keys(StatutoryRate::SCHEMES))],
            'wage_from' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'wage_to' => ['nullable', 'numeric', 'gt:wage_from', 'max:9999999'],
            'band_width' => ['required', 'integer', 'min:0', 'max:1000'],
            'employee_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'wage_ceiling' => ['nullable', 'numeric', 'gt:0', 'max:9999999'],
            'effective_from' => ['required', 'date'],
            'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'source_url' => ['required', 'url:https', 'max:255'],
        ]);

        // Two rates for the same wages on the same day would make the payroll ambiguous
        $overlaps = StatutoryRate::where('scheme', $data['scheme'])
            ->when($current, fn ($q) => $q->whereKeyNot($current->id))
            ->where(fn ($q) => $q->whereNull('wage_to')->orWhere('wage_to', '>', $data['wage_from']))
            ->when($data['wage_to'] ?? null, fn ($q, $wageTo) => $q->where('wage_from', '<', $wageTo))
            ->where(fn ($q) => $q->whereNull('effective_to')->orWhereDate('effective_to', '>=', $data['effective_from']))
            ->when($data['effective_to'] ?? null, fn ($q, $effectiveTo) => $q->whereDate('effective_from', '<=', $effectiveTo))
            ->exists();

        if ($overlaps) {
            throw ValidationException::withMessages(['effective_from' => 'Another '.StatutoryRate::SCHEMES[$data['scheme']].' rate already covers these wages and dates. Enter an end date on that rate first.']);
        }

        return $data;
    }

    private function label(StatutoryRate $rate): string
    {
        return StatutoryRate::SCHEMES[$rate->scheme]." rate {$rate->employee_rate}%";
    }

    private function audit(Request $request, string $event, StatutoryRate $rate): void
    {
        AuditLog::create([
            'user_id' => $request->user()->id,
            'event_type' => "crud_statutory_rate_{$event}",
            'user_role' => $request->user()->role,
            'intent' => 'statutory_rate_crud',
            'rbac_scope_checked' => 'hr_admin',
            'status' => 'executed',
            'details' => ucfirst($event).' '.$this->label($rate)." effective {$rate->effective_from->format('d M Y')}.",
        ]);
    }
}
