<?php

namespace App\Http\Controllers;

use App\Models\Shift;
use App\Models\StaffRequest;
use App\Models\User;
use App\Services\StaffRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StaffRequestController extends Controller
{
    public function __construct(private readonly StaffRequestService $requests) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $filters = $request->validate([
            'view' => ['nullable', Rule::in(['mine', 'review'])],
            'type' => ['nullable', Rule::in([StaffRequest::TYPE_LEAVE, StaffRequest::TYPE_SHIFT_SWAP, StaffRequest::TYPE_OVERTIME])],
        ]);
        $view = $filters['view'] ?? null;

        $staffRequests = StaffRequest::with(['employee.department', 'swapWithEmployee', 'reviewer'])
            ->when($view === 'review', fn ($q) => $q->reviewableBy($user), fn ($q) => $q->visibleTo($user))
            ->when($view === 'mine', fn ($q) => $q->where('employee_id', $user->employee?->id))
            ->when($filters['type'] ?? null, fn ($q, string $type) => $q->where('request_type', $type))
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        return view('requests.index', [
            'staffRequests' => $staffRequests,
            'filters' => $filters,
            'reviewCount' => $user->isStaff() ? 0 : StaffRequest::reviewableBy($user)->count(),
        ]);
    }

    public function create(Request $request): View
    {
        $type = $request->string('type')->toString();

        return $this->form($request->user(), new StaffRequest([
            'request_type' => in_array($type, [StaffRequest::TYPE_SHIFT_SWAP, StaffRequest::TYPE_OVERTIME], true) ? $type : StaffRequest::TYPE_LEAVE,
        ]));
    }

    public function store(Request $request): RedirectResponse
    {
        $staffRequest = $this->requests->submit($request->user(), $this->validatedInput($request));

        return redirect()->route('requests.show', $staffRequest)
            ->with('status', "{$staffRequest->typeLabel()} {$staffRequest->reference()} submitted. Status: {$staffRequest->statusLabel()}.");
    }

    public function show(Request $request, StaffRequest $staffRequest): View
    {
        $user = $request->user();
        abort_unless(StaffRequest::whereKey($staffRequest->id)->visibleTo($user)->exists(), 403, 'You cannot view this request.');

        $staffRequest->load(['employee.department.manager', 'swapWithEmployee', 'targetShift', 'swapWithShift', 'reviewer', 'emailLogs']);

        return view('requests.show', [
            'staffRequest' => $staffRequest,
            'canReview' => $staffRequest->isReviewableBy($user),
            'canEdit' => $staffRequest->isEditableBy($user),
        ]);
    }

    public function edit(Request $request, StaffRequest $staffRequest): View
    {
        abort_unless($staffRequest->isEditableBy($request->user()), 403, 'Only your own pending requests can be edited.');

        return $this->form($request->user(), $staffRequest);
    }

    public function update(Request $request, StaffRequest $staffRequest): RedirectResponse
    {
        $request->merge(['request_type' => $staffRequest->request_type]);
        $this->requests->update($request->user(), $staffRequest, $this->validatedInput($request));

        return redirect()->route('requests.show', $staffRequest)->with('status', "{$staffRequest->reference()} updated.");
    }

    public function cancel(Request $request, StaffRequest $staffRequest): RedirectResponse
    {
        $this->requests->cancel($request->user(), $staffRequest);

        return redirect()->route('requests.show', $staffRequest)->with('status', "{$staffRequest->reference()} cancelled.");
    }

    public function approve(Request $request, StaffRequest $staffRequest): RedirectResponse
    {
        $input = $request->validate([
            'review_notes' => ['nullable', 'string', 'max:500'],
            'manual_ot_amount' => ['nullable', 'numeric', 'min:0.01', 'max:99999'],
        ]);
        $decided = $this->requests->approve($request->user(), $staffRequest, $input['review_notes'] ?? null, isset($input['manual_ot_amount']) ? (float) $input['manual_ot_amount'] : null);

        return redirect()->route('requests.show', $decided)->with('status', "{$decided->reference()}: {$decided->statusLabel()}.");
    }

    public function reject(Request $request, StaffRequest $staffRequest): RedirectResponse
    {
        $input = $request->validate(['review_notes' => ['nullable', 'string', 'max:500']]);
        $decided = $this->requests->reject($request->user(), $staffRequest, $input['review_notes'] ?? null);

        return redirect()->route('requests.show', $decided)->with('status', "{$decided->reference()} rejected.");
    }

    private function form(User $user, StaffRequest $staffRequest): View
    {
        $employee = $user->employee;
        $shifts = $employee
            ? Shift::with('employee')
                ->where('department_id', $employee->department_id)
                ->whereDate('shift_date', '>', today()->toDateString())
                ->whereIn('status', ['scheduled', 'swapped'])
                ->where('is_rest_day', false)
                ->orderBy('shift_date')
                ->get()
            : collect();

        return view('requests.form', [
            'staffRequest' => $staffRequest,
            'employee' => $employee,
            'ownShifts' => $shifts->where('employee_id', $employee?->id),
            'colleagueShifts' => $shifts->where('employee_id', '!=', $employee?->id),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedInput(Request $request): array
    {
        $type = $request->validate([
            'request_type' => ['required', Rule::in([StaffRequest::TYPE_LEAVE, StaffRequest::TYPE_SHIFT_SWAP, StaffRequest::TYPE_OVERTIME])],
        ])['request_type'];

        return ['request_type' => $type, ...$request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:255'],
            ...match ($type) {
                StaffRequest::TYPE_LEAVE => [
                    'leave_category' => ['required', Rule::in(['annual', 'sick', 'unpaid'])],
                    'start_date' => ['required', 'date_format:Y-m-d'],
                    'end_date' => ['required', 'date_format:Y-m-d'],
                ],
                StaffRequest::TYPE_SHIFT_SWAP => [
                    'target_shift_id' => ['required', 'integer'],
                    'swap_with_shift_id' => ['required', 'integer'],
                ],
                StaffRequest::TYPE_OVERTIME => [
                    'start_date' => ['required', 'date_format:Y-m-d'],
                    'overtime_hours' => ['required', 'numeric', 'min:0.5', 'max:12', 'multiple_of:0.5'],
                ],
            },
        ])];
    }
}
