@extends('layouts.app')

@section('title', ($isEdit ? 'Edit Statutory Rate' : 'Add Statutory Rate').' — ALORA')
@section('eyebrow', 'HR RECORDS · STATUTORY RATES')
@section('heading', $isEdit ? 'Edit Statutory Rate' : 'Add Statutory Rate')
@section('subheading', 'Copy the figures from the official KWSP or PERKESO table and keep the link to it.')

@section('content')
@php
    $label = 'block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] mb-1.5';
    $input = 'w-full rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3.5 py-2.5 text-[14px] focus:border-[#14140f] focus:outline-none';
    $fields = [
        ['wage_from', 'Wages above (RM)', 'number', '0.01', $rate->wage_from ?? 0, true],
        ['wage_to', 'Up to (RM, empty for no limit)', 'number', '0.01', $rate->wage_to, false],
        ['employee_rate', 'Employee rate (%)', 'number', '0.001', $rate->employee_rate, true],
        ['band_width', 'Wage band (RM, 0 for exact wage)', 'number', '1', $rate->band_width ?? 0, true],
        ['wage_ceiling', 'Wage ceiling (RM, optional)', 'number', '0.01', $rate->wage_ceiling, false],
        ['effective_from', 'Effective from', 'date', null, $rate->effective_from?->toDateString(), true],
        ['effective_to', 'Effective to (optional)', 'date', null, $rate->effective_to?->toDateString(), false],
    ];
@endphp
<div class="space-y-8 max-w-2xl">
    @include('partials.crud-nav')

    <form method="POST" action="{{ $isEdit ? route('statutory-rates.update', $rate) : route('statutory-rates.store') }}" class="rounded-[28px] bg-[#f5f5eb] p-7 sm:p-10 space-y-5">
        @csrf
        @if($isEdit) @method('PUT') @endif

        <div class="grid sm:grid-cols-2 gap-5">
            <div>
                <label for="scheme" class="{{ $label }}">Scheme</label>
                <select id="scheme" name="scheme" class="{{ $input }}">
                    @foreach(\App\Models\StatutoryRate::SCHEMES as $value => $name)
                        <option value="{{ $value }}" @selected(old('scheme', $rate->scheme) === $value)>{{ $name }}</option>
                    @endforeach
                </select>
                @error('scheme') <p class="mt-1 text-[12px] font-medium">{{ $message }}</p> @enderror
            </div>
            @foreach($fields as [$name, $text, $type, $step, $value, $required])
                <div>
                    <label for="{{ $name }}" class="{{ $label }}">{{ $text }}</label>
                    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" @if($step) step="{{ $step }}" min="0" @endif value="{{ old($name, $value) }}" @required($required) class="{{ $input }}">
                    @error($name) <p class="mt-1 text-[12px] font-medium">{{ $message }}</p> @enderror
                </div>
            @endforeach
        </div>

        <div>
            <label for="source_url" class="{{ $label }}">Official source (link)</label>
            <input id="source_url" name="source_url" type="url" value="{{ old('source_url', $rate->source_url) }}" required class="{{ $input }}">
            @error('source_url') <p class="mt-1 text-[12px] font-medium">{{ $message }}</p> @enderror
        </div>

        <div class="pt-4 border-t border-[#d2d2c8] flex flex-wrap items-center gap-4">
            <button type="submit" class="px-7 py-3 rounded-[28px] bg-[#beff50] hover:bg-[#b2f542] text-[#14140f] text-[15px] font-medium cursor-pointer">{{ $isEdit ? 'Save Rate' : 'Add Rate' }}</button>
            <a href="{{ route('statutory-rates.index') }}" class="text-[14px] font-medium text-[#14140f] border-b border-[#14140f] pb-0.5">Cancel</a>
        </div>
    </form>
</div>
@endsection
