@php
    $u = auth()->user();
    $tabs = [];
    if ($u->isManager() || $u->isHrAdmin()) {
        $tabs[] = ['route' => 'employees.index', 'match' => 'employees.*', 'label' => 'Employees'];
        $tabs[] = ['route' => 'shifts.index', 'match' => 'shifts.*', 'label' => 'Shift Roster'];
        $tabs[] = ['route' => 'requests.index', 'match' => 'requests.*', 'label' => 'Requests'];
        $tabs[] = ['route' => 'policies.index', 'match' => 'policies.*', 'label' => 'Policies (RAG)'];
        $tabs[] = ['route' => 'attendance.index', 'match' => 'attendance.*', 'label' => 'Attendance'];
        $tabs[] = ['route' => 'emails.index', 'match' => 'emails.*', 'label' => 'Email Outbox'];
        $tabs[] = ['route' => 'departments.index', 'match' => 'departments.*', 'label' => 'Departments'];
        if ($u->isHrAdmin()) {
            $tabs[] = ['route' => 'statutory-rates.index', 'match' => 'statutory-rates.*', 'label' => 'Statutory Rates'];
        }
    } else {
        $tabs[] = ['route' => 'shifts.index', 'match' => 'shifts.*', 'label' => 'Weekly Shift Roster'];
        $tabs[] = ['route' => 'requests.index', 'match' => 'requests.*', 'label' => 'My Requests'];
        $tabs[] = ['route' => 'policies.index', 'match' => 'policies.*', 'label' => 'Policies (RAG)'];
    }
@endphp

<nav aria-label="HR Records modules" class="flex flex-wrap items-center gap-2 pb-6 border-b border-[#d2d2c8]">
    @foreach($tabs as $tab)
        @php $active = request()->routeIs($tab['match']); @endphp
        <a href="{{ route($tab['route']) }}"
           aria-current="{{ $active ? 'page' : 'false' }}"
           class="px-4 py-2 rounded-full text-[13px] font-medium whitespace-nowrap transition-colors duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#14140f] {{ $active ? 'bg-[#beff50] text-[#14140f]' : 'bg-[#f5f5eb] text-[#6e6e64] hover:text-[#14140f] border border-[#d2d2c8]' }}">
            {{ $tab['label'] }}
        </a>
    @endforeach
</nav>
