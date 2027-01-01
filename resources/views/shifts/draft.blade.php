@extends('layouts.app')

@section('title', 'Shift Draft Preview — ALORA')
@section('eyebrow', 'HR RECORDS · SHIFT DRAFT PREVIEW')
@section('heading', 'Shift Draft for '.$department->name)
@section('subheading', 'Copied from the previous week into '.$from->format('d M Y').' to '.$from->copy()->addDays(6)->format('d M Y').'. Nothing is saved until you confirm.')

@section('content')
<div class="space-y-8">
    @include('partials.crud-nav')

    @if($violations)
        <section role="alert" class="rounded-[28px] bg-[#14140f] text-[#f5f5eb] p-7 space-y-3">
            <h2 class="text-[18px] font-medium text-[#beff50]">Blocked by the Employment Act 1955 limits</h2>
            <ul class="text-[14px] space-y-1.5">
                @foreach($violations as $violation)
                    <li>{{ $violation }}</li>
                @endforeach
            </ul>
        </section>
    @endif

    @if($rows)
        <section class="overflow-x-auto rounded-[28px] border border-[#d2d2c8] bg-[#ffffff]">
            <table class="min-w-full divide-y divide-[#d2d2c8] text-[13px]">
                <thead class="bg-[#f5f5eb]">
                <tr>
                    @foreach($headers as $header)
                        <th scope="col" class="px-4 py-3 text-left text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64]">{{ $header }}</th>
                    @endforeach
                </tr>
                </thead>
                <tbody class="divide-y divide-[#d2d2c8]">
                @foreach($rows as $row)
                    <tr>
                        @foreach($row as $cell)
                            <td class="px-4 py-3 whitespace-nowrap tabular-nums">{{ $cell }}</td>
                        @endforeach
                    </tr>
                @endforeach
                </tbody>
            </table>
        </section>
    @else
        <p class="rounded-[28px] bg-[#f5f5eb] p-10 text-center text-[14px] text-[#6e6e64]">There is nothing to copy. The previous week has no shifts, or everybody is already rostered or on leave.</p>
    @endif

    <div class="flex flex-wrap items-center gap-4">
        @if($rows && ! $violations)
            <form method="POST" action="{{ route('shifts.draft.store') }}">
                @csrf
                <input type="hidden" name="department_id" value="{{ $department->id }}">
                <input type="hidden" name="week" value="{{ $from->toDateString() }}">
                <button type="submit" class="px-7 py-3 rounded-[28px] bg-[#beff50] hover:bg-[#b2f542] text-[#14140f] text-[15px] font-medium cursor-pointer">Confirm {{ count($rows) }} Shifts</button>
            </form>
        @endif
        <a href="{{ route('shifts.index', ['week' => $from->toDateString()]) }}" class="text-[14px] font-medium text-[#14140f] border-b border-[#14140f] pb-0.5">Back to the roster</a>
    </div>
</div>
@endsection
