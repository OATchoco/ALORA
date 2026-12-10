@extends('layouts.app')

@section('title', ($isEdit ? 'Edit Policy' : 'Add Policy').' — ALORA')
@section('eyebrow', 'HR RECORDS · PRE-RETRIEVAL RBAC-RAG CRUD')
@section('heading', $isEdit ? 'Edit Policy: '.$policy->code : 'Add New HR Policy')
@section('subheading', 'Assign the RBAC access_scope so ALORA filters this document before MySQL retrieval in Agent Chat.')

@section('content')
<div class="space-y-8 max-w-3xl">
    @include('partials.crud-nav')

    <form method="POST" action="{{ $isEdit ? route('policies.update', $policy) : route('policies.store') }}"
          class="rounded-[28px] bg-[#f5f5eb] p-7 sm:p-10 space-y-5">
        @csrf
        @if($isEdit) @method('PUT') @endif

        <div class="grid sm:grid-cols-2 gap-5">
            <div>
                <label for="code" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] mb-1.5">Policy Code</label>
                <input id="code" name="code" type="text" value="{{ old('code', $policy->code) }}" required placeholder="POL-WFH-01"
                       class="w-full rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3.5 py-2.5 text-[14px] focus:border-[#14140f] focus:outline-none">
                @error('code') <p class="mt-1 text-[12px] text-[#14140f] font-medium">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="access_scope" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] mb-1.5">Pre-Retrieval RBAC Scope</label>
                <select id="access_scope" name="access_scope" required class="w-full rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3.5 py-2.5 text-[14px] focus:border-[#14140f] focus:outline-none">
                    <option value="public" @selected(old('access_scope', $policy->access_scope) === 'public')>public (All roles)</option>
                    <option value="manager" @selected(old('access_scope', $policy->access_scope) === 'manager')>manager (Manager &amp; HR Admin)</option>
                    <option value="hr_admin" @selected(old('access_scope', $policy->access_scope) === 'hr_admin')>hr_admin (HR Admin Only)</option>
                </select>
            </div>

            <div>
                <label for="category" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] mb-1.5">Category</label>
                <select id="category" name="category" required class="w-full rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3.5 py-2.5 text-[14px] focus:border-[#14140f] focus:outline-none">
                    @foreach(['leave', 'attendance', 'compensation', 'conduct', 'payroll'] as $cat)
                        <option value="{{ $cat }}" @selected(old('category', $policy->category) === $cat)>{{ ucfirst($cat) }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="department_id" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] mb-1.5">Department (Optional)</label>
                <select id="department_id" name="department_id" class="w-full rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3.5 py-2.5 text-[14px] focus:border-[#14140f] focus:outline-none">
                    <option value="">— Company-Wide —</option>
                    @foreach($departments as $dept)
                        <option value="{{ $dept->id }}" @selected(old('department_id', $policy->department_id) == $dept->id)>{{ $dept->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div>
            <label for="title" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] mb-1.5">Policy Title</label>
            <input id="title" name="title" type="text" value="{{ old('title', $policy->title) }}" required placeholder="Hybrid & Remote Work Guidelines"
                   class="w-full rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3.5 py-2.5 text-[14px] focus:border-[#14140f] focus:outline-none">
            @error('title') <p class="mt-1 text-[12px] text-[#14140f] font-medium">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="keywords" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] mb-1.5">Search Keywords (Space-separated for RAG matching)</label>
            <input id="keywords" name="keywords" type="text" value="{{ old('keywords', $policy->keywords) }}" placeholder="remote wfh hybrid home work allowance"
                   class="w-full rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3.5 py-2.5 text-[14px] focus:border-[#14140f] focus:outline-none">
        </div>

        <div>
            <label for="content" class="block text-[10px] font-medium uppercase tracking-[0.1em] text-[#6e6e64] mb-1.5">Policy Content</label>
            <textarea id="content" name="content" rows="5" required placeholder="Full policy text retrieved by ALORA RBAC-RAG..."
                      class="w-full rounded-[8px] bg-[#ffffff] text-[#000000] border border-[#d2d2c8] px-3.5 py-2.5 text-[14px] leading-[1.5] focus:border-[#14140f] focus:outline-none">{{ old('content', $policy->content) }}</textarea>
            @error('content') <p class="mt-1 text-[12px] text-[#14140f] font-medium">{{ $message }}</p> @enderror
        </div>

        <div class="pt-4 border-t border-[#d2d2c8] flex flex-wrap items-center gap-4">
            <button type="submit" class="px-7 py-3 rounded-[28px] bg-[#beff50] hover:bg-[#b2f542] text-[#14140f] text-[15px] font-medium cursor-pointer">
                {{ $isEdit ? 'Save Policy Changes' : 'Publish Policy to RAG' }}
            </button>
            <a href="{{ route('policies.index') }}" class="text-[14px] font-medium text-[#14140f] border-b border-[#14140f] pb-0.5">Cancel</a>
        </div>
    </form>
</div>
@endsection
