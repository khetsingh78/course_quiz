@extends('admin/layout/app')
@section('title', 'Students List')


@section('header')
    <header class="h-20 bg-white border-b border-slate-200 flex items-center justify-between px-8 shrink-0">
        <div>
            <h2 class="text-xl font-bold">Students List</h2>
            <p class="text-xs text-slate-500">Click any student row or View button to inspect orders, payments, and status.</p>
        </div>
        <div class="flex items-center gap-4">
            <a href="{{ route('admin.users.export', request()->only(['search', 'purchase_status'])) }}"
                class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-lg transition-colors">
                Export Users
            </a>
            <div class="relative w-64">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" xmlns="http://www.w3.org/2000/svg"
                    width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                    stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="11" cy="11" r="8" />
                    <path d="m21 21-4.3-4.3" />
                </svg>
                <form method="GET" action="{{ route('admin.users.index') }}">
                    @if (request('purchase_status'))
                        <input type="hidden" name="purchase_status" value="{{ request('purchase_status') }}">
                    @endif
                    <input type="text" name="search" value="{{ request('search') }}"
                        placeholder="Search name, email, phone..."
                        class="w-full pl-9 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm outline-none focus:ring-2 focus:ring-indigo-500 transition-all"
                        onkeypress="if(event.key === 'Enter') this.form.submit()">
                </form>
            </div>
        </div>
    </header>
@endsection

@section('content')

    <div class="flex-1 overflow-y-auto p-8">
        <div class="max-w-7xl mx-auto">
            <div class="flex flex-wrap items-center gap-1.5 mb-4">
                @foreach (['' => 'All Customers', 'paid' => 'Paid Customers', 'unpaid' => 'Unpaid Customers'] as $value => $label)
                    @php
                        $isActive = request('purchase_status', '') === $value;
                        $url = route('admin.users.index', array_filter([
                            'search' => request('search'),
                            'purchase_status' => $value !== '' ? $value : null,
                        ]));
                    @endphp
                    <a href="{{ $url }}"
                        class="px-3.5 py-1.5 rounded-xl text-xs font-semibold transition-all {{ $isActive ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr
                            class="text-xs font-semibold text-slate-500 uppercase tracking-wider border-b border-slate-100 bg-slate-50/50">
                            <th class="px-6 py-4">Name</th>
                            <th class="px-6 py-4">Email</th>
                            <th class="px-6 py-4">Phone</th>
                            <th class="px-6 py-4">Orders</th>
                            <th class="px-6 py-4">Join Date</th>
                            <th class="px-6 py-4">Status</th>
                            {{-- <th class="px-6 py-4 text-right">Actions</th> --}}
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">

                        @forelse ($user ?? [] as $item)
                            @php
                                $viewUrl = '' /* route('admin.users.show', $item->id) */;
                            @endphp
                            <tr onclick="window.location='{{ $viewUrl }}'"
                                class="hover:bg-indigo-50/40 transition-colors group cursor-pointer">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <img src="https://api.dicebear.com/7.x/avataaars/svg?seed={{ urlencode($item->name ?? 'User') }}"
                                            alt="{{ $item->name }}"
                                            class="w-10 h-10 rounded-full bg-indigo-50 border border-slate-100">
                                        <div>
                                            <span class="font-semibold text-slate-900 group-hover:text-indigo-700 transition-colors block">
                                                {{ $item->name ?? 'N/A' }}
                                            </span>
                                            @if (($item->role ?? 'user') === 'admin')
                                                <span class="text-[10px] font-bold uppercase tracking-wider text-indigo-600">Admin</span>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-sm text-slate-600">{{ $item->email ?? 'N/A' }}</td>
                                <td class="px-6 py-4 text-sm text-slate-600">{{ $item->phone ?? 'N/A' }}</td>
                                <td class="px-6 py-4 text-sm">
                                    @if (($item->orders_count ?? 0) > 0 || ($item->subscriptions_count ?? 0) > 0)
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            @if (($item->orders_count ?? 0) > 0)
                                                <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-indigo-50 text-indigo-700">
                                                    {{ $item->paid_orders_count }}/{{ $item->orders_count }} paid
                                                </span>
                                            @endif
                                            @if (($item->subscriptions_count ?? 0) > 0)
                                                <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-amber-50 text-amber-700">
                                                    {{ $item->subscriptions_count }} sub
                                                </span>
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-xs text-slate-400">No orders</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-sm text-slate-600">{{ $item->created_at?->format('d M Y') ?? 'N/A' }}</td>
                                <td class="px-6 py-4">
                                    <span
                                        class="px-2 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider bg-emerald-100 text-emerald-700">Active</span>
                                </td>
                                {{-- <td class="px-6 py-4 text-right" onclick="event.stopPropagation()">
                                    <a href="{{ $viewUrl }}"
                                        title="View student orders & details"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-indigo-600 bg-indigo-50 hover:bg-indigo-600 hover:text-white rounded-lg transition-all">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15"
                                            viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                            stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z" />
                                            <circle cx="12" cy="12" r="3" />
                                        </svg>
                                        View
                                    </a>
                                </td> --}}
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-12 text-center text-sm text-slate-500">
                                    No students found{{ request('search') ? ' matching "' . request('search') . '"' : '' }}.
                                </td>
                            </tr>
                        @endforelse

                    </tbody>
                </table>
            </div>
        </div>
    </div>

@endsection
