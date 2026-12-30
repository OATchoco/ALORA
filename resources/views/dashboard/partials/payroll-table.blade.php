{{-- $drafts, and $firstColumns: "employee" on a payroll batch or "period" on one employee's page --}}
@php
    $byPeriod = ($firstColumns ?? 'employee') === 'period';
    $th = 'px-2.5 py-3 text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] whitespace-nowrap';
    $td = 'px-2.5 py-3 whitespace-nowrap text-right tabular-nums';
    $money = fn ($amount) => number_format((float) $amount, 2);
@endphp
<table class="min-w-full divide-y divide-[#d2d2c8] text-[13px]">
    <thead class="bg-[#ffffff]">
    <tr>
        @foreach($byPeriod ? ['Period', 'Status'] : ['Code', 'Employee'] as $heading)
            <th scope="col" class="{{ $th }} text-left">{{ $heading }}</th>
        @endforeach
        @foreach(['Base', 'Allow + Encash', 'Overtime', 'Unpaid Days', 'EPF', 'SOCSO', 'EIS', 'Late Ded.', 'Net (RM)'] as $heading)
            <th scope="col" class="{{ $th }} text-right">{{ $heading }}</th>
        @endforeach
    </tr>
    </thead>
    <tbody class="divide-y divide-[#d2d2c8]">
    @foreach($drafts as $draft)
        <tr class="hover:bg-[#f5f5eb]/60 transition-colors">
            @if($byPeriod)
                <td class="px-2.5 py-3 font-medium tabular-nums">{{ $draft->pay_period }}</td>
                <td class="px-2.5 py-3 whitespace-nowrap"><span class="px-3 py-1 rounded-full bg-[#f5f5eb] text-[10px] font-medium uppercase tracking-[0.1em]">{{ str_replace('_', ' ', $draft->status) }}</span></td>
            @else
                <td class="px-2.5 py-3 whitespace-nowrap tabular-nums font-medium">{{ $draft->employee->employee_code }}</td>
                <td class="px-2.5 py-3 whitespace-nowrap">{{ $draft->employee->full_name }}</td>
            @endif
            <td class="{{ $td }}">{{ $money($draft->base_salary_rm) }}</td>
            <td class="{{ $td }}">{{ $money((float) $draft->allowance_rm + (float) $draft->leave_encashment_rm) }}</td>
            <td class="{{ $td }}">{{ $money($draft->overtime_rm) }}</td>
            @foreach(['unpaid_days_rm', 'epf_deduction_rm', 'socso_deduction_rm', 'eis_deduction_rm', 'late_deduction_rm'] as $column)
                <td class="{{ $td }} text-[#6e6e64]">{{ (float) $draft->{$column} > 0 ? '-' : '' }}{{ $money($draft->{$column}) }}</td>
            @endforeach
            <td class="{{ $td }} font-medium">{{ $money($draft->net_salary_rm) }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
