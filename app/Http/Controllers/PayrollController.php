<?php

namespace App\Http\Controllers;

use App\Models\ActionRequest;
use App\Models\AuditLog;
use App\Models\PayrollDraft;
use App\Services\AloraAgentService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PayrollController extends Controller
{
    /** Column title => payroll_drafts column. */
    private const EXPORT_COLUMNS = [
        'Base Salary (RM)' => 'base_salary_rm',
        'Allowance (RM)' => 'allowance_rm',
        'Leave Encashment (RM)' => 'leave_encashment_rm',
        'Overtime (RM)' => 'overtime_rm',
        'Unpaid Days (RM)' => 'unpaid_days_rm',
        'EPF (RM)' => 'epf_deduction_rm',
        'SOCSO (RM)' => 'socso_deduction_rm',
        'EIS (RM)' => 'eis_deduction_rm',
        'Late Deduction (RM)' => 'late_deduction_rm',
        'Net Pay (RM)' => 'net_salary_rm',
    ];

    public function index(): View
    {
        return view('payroll.index', [
            'batches' => ActionRequest::with(['requestedBy', 'reviewedBy'])
                ->withCount('payrollDrafts')
                ->where('action_type', 'payroll_draft')
                ->latest('id')
                ->paginate(12),
        ]);
    }

    /**
     * Started by the Generate Payroll Draft button, after HR Admin confirms.
     */
    public function draft(Request $request, AloraAgentService $agent): RedirectResponse
    {
        $validated = $request->validate(['month' => ['required', 'date_format:Y-m']]);

        return $this->afterAgentAction($agent->draftPayroll($request->user(), Carbon::parse($validated['month'].'-01')));
    }

    /**
     * Only approved payroll leaves ALORA.
     */
    public function export(Request $request, ActionRequest $actionRequest): StreamedResponse
    {
        abort_unless($actionRequest->action_type === 'payroll_draft' && $actionRequest->status === 'approved', 404);

        $drafts = $actionRequest->payrollDrafts()->with('employee')->get();

        AuditLog::create([
            'user_id' => $request->user()->id,
            'action_request_id' => $actionRequest->id,
            'event_type' => 'payroll_exported',
            'user_role' => $request->user()->role,
            'intent' => 'payroll_export',
            'rbac_scope_checked' => 'hr_admin',
            'status' => 'executed',
            'details' => "Exported approved payroll Action #{$actionRequest->id} ({$drafts->count()} employees).",
        ]);

        return response()->streamDownload(function () use ($drafts): void {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Pay Period', 'Code', 'Employee', ...array_keys(self::EXPORT_COLUMNS)], escape: '');

            $drafts->each(fn (PayrollDraft $draft) => fputcsv($file, [
                $draft->pay_period,
                $this->asText($draft->employee->employee_code),
                $this->asText($draft->employee->full_name),
                ...array_map(fn (string $column) => $draft->{$column}, array_values(self::EXPORT_COLUMNS)),
            ], escape: ''));

            fclose($file);
        }, "alora-payroll-{$actionRequest->payload['pay_period']}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * A spreadsheet runs a cell that starts with one of these signs as a formula.
     */
    private function asText(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) === 1 ? "'".$value : $value;
    }
}
