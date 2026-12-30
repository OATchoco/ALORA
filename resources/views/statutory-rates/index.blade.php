@extends('layouts.app')

@section('title', 'Statutory Rates — ALORA')
@section('eyebrow', 'HR RECORDS · STATUTORY RATES')
@section('heading', 'Statutory Rates')
@section('subheading', 'Employee share of EPF, SOCSO and EIS used by the payroll draft. Rates are for Malaysian employees below 60 years old.')

@section('content')
@php $th = 'px-4 py-3.5 text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] whitespace-nowrap'; @endphp
<div class="space-y-8">
    @include('partials.crud-nav')

    <div class="flex flex-wrap items-center justify-between gap-4">
        <p class="text-[14px] text-[#6e6e64] max-w-2xl">When a rate changes, enter an end date on the old one and add the new one. Drafts that already exist keep their amounts. Income tax (PCB) and LINDUNG 24 Jam are not calculated.</p>
        <a href="{{ route('statutory-rates.create') }}"
           class="px-6 py-3 rounded-[28px] bg-[#beff50] hover:bg-[#b2f542] text-[#14140f] text-[14px] font-medium whitespace-nowrap">
            + Add Rate
        </a>
    </div>

    <section aria-label="Statutory rates" class="rounded-[28px] border border-[#d2d2c8] bg-[#ffffff] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-[#d2d2c8] text-[13px]">
                <thead class="bg-[#f5f5eb]">
                <tr>
                    <th scope="col" class="{{ $th }} text-left">Scheme</th>
                    <th scope="col" class="{{ $th }} text-left">Monthly Wages</th>
                    <th scope="col" class="{{ $th }} text-right">Employee Rate</th>
                    <th scope="col" class="{{ $th }} text-right">Wage Band</th>
                    <th scope="col" class="{{ $th }} text-right">Wage Ceiling</th>
                    <th scope="col" class="{{ $th }} text-left">Effective</th>
                    <th scope="col" class="{{ $th }} text-right">Actions</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-[#d2d2c8]">
                @forelse($rates as $rate)
                    <tr class="hover:bg-[#f5f5eb]/60 transition-colors">
                        <td class="px-4 py-4 font-medium whitespace-nowrap">{{ \App\Models\StatutoryRate::SCHEMES[$rate->scheme] }}</td>
                        <td class="px-4 py-4 tabular-nums whitespace-nowrap">Above RM {{ number_format((float) $rate->wage_from, 2) }}@if($rate->wage_to) to RM {{ number_format((float) $rate->wage_to, 2) }}@endif</td>
                        <td class="px-4 py-4 text-right tabular-nums">{{ (float) $rate->employee_rate }}%</td>
                        <td class="px-4 py-4 text-right tabular-nums">{{ $rate->band_width ? 'RM '.$rate->band_width : 'Exact wage' }}</td>
                        <td class="px-4 py-4 text-right tabular-nums">{{ $rate->wage_ceiling ? 'RM '.number_format((float) $rate->wage_ceiling, 2) : 'None' }}</td>
                        <td class="px-4 py-4 tabular-nums whitespace-nowrap">{{ $rate->effective_from->format('d M Y') }} to {{ $rate->effective_to?->format('d M Y') ?? 'now' }}</td>
                        <td class="px-4 py-4 text-right whitespace-nowrap space-x-3">
                            <a href="{{ $rate->source_url }}" target="_blank" rel="noopener" class="text-[13px] font-medium text-[#6e6e64] hover:text-[#14140f]">Source</a>
                            <a href="{{ route('statutory-rates.edit', $rate) }}" class="text-[13px] font-medium text-[#14140f] border-b border-[#14140f] hover:opacity-70">Edit</a>
                            <form method="POST" action="{{ route('statutory-rates.destroy', $rate) }}" onsubmit="return confirm('Delete this rate?');" class="inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-[13px] font-medium text-[#6e6e64] hover:text-[#14140f] cursor-pointer">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-6 py-10 text-center text-[#6e6e64]">No rates yet. Payroll cannot be drafted without them.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
