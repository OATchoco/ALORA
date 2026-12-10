@extends('layouts.app')

@section('title', ($isEdit ? 'Edit Department' : 'Add Department').' — ALORA')
@section('eyebrow', 'HR RECORDS · DEPARTMENT CRUD')
@section('heading', $isEdit ? 'Edit Department: '.$department->name : 'Add New Department')
@section('subheading', 'Define organizational code, description, and responsible department manager.')

@section('content')
<div class="space-y-8 max-w-2xl">
    @include('partials.crud-nav')

    <form method="POST" action="{{ $isEdit ? route('departments.update', $department) : route('departments.store') }}"
          class="rounded-[28px] bg-[#f5f5eb] p-7 sm:p-10 space-y-5">
        @csrf
        @if($isEdit) @method('PUT') @endif

        <div class="grid sm:grid-cols-2 gap-5">
            <div>
                <label for="code" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] mb-1.5">Department Code</label>
                <input id="code" name="code" type="text" value="{{ old('code', $department->code) }}" required placeholder="FIN"
                       class="w-full rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3.5 py-2.5 text-[14px] uppercase focus:border-[#14140f] focus:outline-none">
                @error('code') <p class="mt-1 text-[12px] text-[#14140f] font-medium">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="name" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] mb-1.5">Department Name</label>
                <input id="name" name="name" type="text" value="{{ old('name', $department->name) }}" required placeholder="Finance & Compliance"
                       class="w-full rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3.5 py-2.5 text-[14px] focus:border-[#14140f] focus:outline-none">
                @error('name') <p class="mt-1 text-[12px] text-[#14140f] font-medium">{{ $message }}</p> @enderror
            </div>
        </div>

        <div>
            <label for="manager_user_id" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] mb-1.5">Department Manager (Optional)</label>
            <select id="manager_user_id" name="manager_user_id" class="w-full rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3.5 py-2.5 text-[14px] focus:border-[#14140f] focus:outline-none">
                <option value="">— Unassigned —</option>
                @foreach($managers as $mgr)
                    <option value="{{ $mgr->id }}" @selected(old('manager_user_id', $department->manager_user_id) == $mgr->id)>{{ $mgr->name }} ({{ $mgr->roleLabel() }})</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="description" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] mb-1.5">Description</label>
            <textarea id="description" name="description" rows="3" placeholder="Core responsibilities and operational scope..."
                      class="w-full rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3.5 py-2.5 text-[14px] focus:border-[#14140f] focus:outline-none">{{ old('description', $department->description) }}</textarea>
        </div>

        <div class="pt-4 border-t border-[#d2d2c8] flex flex-wrap items-center gap-4">
            <button type="submit" class="px-7 py-3 rounded-[28px] bg-[#beff50] hover:bg-[#b2f542] text-[#14140f] text-[15px] font-medium cursor-pointer">
                {{ $isEdit ? 'Save Department' : 'Create Department' }}
            </button>
            <a href="{{ route('departments.index') }}" class="text-[14px] font-medium text-[#14140f] border-b border-[#14140f] pb-0.5">Cancel</a>
        </div>
    </form>
</div>
@endsection
