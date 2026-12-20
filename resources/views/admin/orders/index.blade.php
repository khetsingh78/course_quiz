@extends('admin/layout/app')
@section('title', 'Orders')

@section('header')
    <header class="h-20 bg-white border-b border-slate-200 flex items-center justify-between px-8 shrink-0 gap-4">
        <div>
            <h2 class="text-xl font-bold text-slate-900">Orders</h2>
            <p class="text-xs text-slate-500">All course and test series orders. Click any row to view full payment & student details.</p>
        </div>
        <form method="GET" action="{{ route('admin.orders.index') }}" class="flex items-center gap-2 shrink-0">
            <a href="{{ route('admin.orders.export', request()->only(['search', 'status', 'type'])) }}"
                class="px-3 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-lg transition-colors whitespace-nowrap">
                Export Orders
            </a>
            @if (request('status'))
                <input type="hidden" name="status" value="{{ request('status') }}">
            @endif
            @if (request('type'))
                <input type="hidden" name="type" value="{{ request('type') }}">
            @endif
            <div class="relative w-72">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" xmlns="http://www.w3.org/2000/svg"
                    width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                    stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="11" cy="11" r="8" />
                    <path d="m21 21-4.3-4.3" />
                </svg>
                <input type="text" name="search" value="{{ request('search') }}"
                    placeholder="Order ID, payment ID, student, item..."
                    class="w-full pl-9 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm outline-none focus:ring-2 focus:ring-indigo-500 transition-all">
            </div>
            <button type="submit"
                class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg transition-colors">
                Search
            </button>
            @if (request()->hasAny(['search', 'status', 'type']))
                <a href="{{ route('admin.orders.index') }}"
                    class="px-3 py-2 text-sm font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg transition-colors">
                    Reset
                </a>
            @endif
        </form>
    </header>
@endsection

@section('content')
    @php
        $paymentBadge = fn (string $status) => match (strtolower($status)) {
            'paid' => 'bg-emerald-100 text-emerald-700 border-emerald-200',
            'pending' => 'bg-amber-100 text-amber-700 border-amber-200',
            'failed' => 'bg-red-100 text-red-700 border-red-200',
            'refunded' => 'bg-purple-100 text-purple-700 border-purple-200',
            default => 'bg-slate-100 text-slate-700 border-slate-200',
        };
    @endphp

    <div class="flex-1 overflow-y-auto p-8">
        <div class="max-w-7xl mx-auto space-y-6">

            {{-- Summary KPI Cards --}}
            <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
                <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Orders</p>
                    <p class="text-2xl font-bold text-slate-900 mt-1">{{ $summary['total'] }}</p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Paid Revenue</p>
                    <p class="text-2xl font-bold text-emerald-600 mt-1">₹{{ number_format($summary['revenue'], 2) }}</p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Paid</p>
                    <p class="text-2xl font-bold text-indigo-600 mt-1">{{ $summary['paid'] }}</p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Pending</p>
                    <p class="text-2xl font-bold text-amber-600 mt-1">{{ $summary['pending'] }}</p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Failed / Refunded</p>
                    <p class="text-2xl font-bold text-red-600 mt-1">{{ $summary['failed'] + $summary['refunded'] }}</p>
                </div>
            </div>

            {{-- Filters --}}
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-1.5">
                    @foreach (['' => 'All Status', 'paid' => 'Paid', 'pending' => 'Pending', 'failed' => 'Failed', 'refunded' => 'Refunded'] as $val => $label)
                        @php
                            $isActive = (string) request('status', '') === $val;
                            $url = route('admin.orders.index', array_filter([
                                'search' => request('search'),
                                'type' => request('type'),
                                'status' => $val !== '' ? $val : null,
                            ]));
                        @endphp
                        <a href="{{ $url }}"
                            class="px-3.5 py-1.5 rounded-xl text-xs font-semibold transition-all {{ $isActive ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                            {{ $label }}
                        </a>
                    @endforeach
                </div>

                <div class="flex items-center gap-1.5">
                    @foreach (['' => 'All Types', 'Course' => 'Courses', 'Test-Series' => 'Test Series'] as $val => $label)
                        @php
                            $isActive = (string) request('type', '') === $val;
                            $url = route('admin.orders.index', array_filter([
                                'search' => request('search'),
                                'status' => request('status'),
                                'type' => $val !== '' ? $val : null,
                            ]));
                        @endphp
                        <a href="{{ $url }}"
                            class="px-3.5 py-1.5 rounded-xl text-xs font-semibold transition-all {{ $isActive ? 'bg-indigo-600 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                            {{ $label }}
                        </a>
                    @endforeach
                </div>
            </div>

            {{-- Orders Table --}}
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="text-xs font-semibold text-slate-500 uppercase tracking-wider border-b border-slate-100 bg-slate-50/70">
                            <th class="px-6 py-4">Order</th>
                            <th class="px-6 py-4">Student</th>
                            <th class="px-6 py-4">Item / Type</th>
                            <th class="px-6 py-4">Amount</th>
                            <th class="px-6 py-4">Payment</th>
                            <th class="px-6 py-4">Validation</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($orders as $order)
                            @php
                                $orderUrl = route('admin.orders.show', $order->id);
                                $isVerified = !empty($order->signature);
                            @endphp
                            <tr onclick="window.location='{{ $orderUrl }}'"
                                class="hover:bg-indigo-50/40 transition-colors cursor-pointer group">
                                <td class="px-6 py-4 text-sm">
                                    <div class="font-bold text-slate-900 group-hover:text-indigo-700 transition-colors">
                                        #{{ $order->id }}
                                    </div>
                                    <div class="text-xs text-slate-500">{{ $order->order_number ?: 'N/A' }}</div>
                                    <div class="text-[11px] text-slate-400 mt-0.5">{{ $order->created_at?->format('d M Y, h:i A') }}</div>
                                </td>
                                <td class="px-6 py-4 text-sm">
                                    <div class="font-semibold text-slate-900">{{ $order->user->name ?? 'Deleted User' }}</div>
                                    <div class="text-xs text-slate-500">{{ $order->user->email ?? 'N/A' }}</div>
                                    @if ($order->user?->phone)
                                        <div class="text-[11px] text-slate-400">{{ $order->user->phone }}</div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-sm">
                                    @forelse ($order->items as $item)
                                        <div class="mb-1 last:mb-0">
                                            <div class="font-semibold text-slate-800">{{ $item->course->title ?? 'Deleted Item' }}</div>
                                            <span class="inline-block mt-0.5 px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider {{ ($item->course->type ?? '') === 'Test-Series' ? 'bg-purple-50 text-purple-700' : 'bg-blue-50 text-blue-700' }}">
                                                {{ $item->course->type ?? 'Item' }}
                                            </span>
                                        </div>
                                    @empty
                                        <span class="text-xs text-slate-400">No items</span>
                                    @endforelse
                                </td>
                                <td class="px-6 py-4 text-sm">
                                    <div class="font-bold text-slate-900">₹{{ number_format((float) $order->final_amount, 2) }}</div>
                                    @if ((float) $order->dis_amount > 0)
                                        <div class="text-[11px] text-emerald-600">Disc: -₹{{ number_format((float) $order->dis_amount, 2) }}</div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-xs">
                                    <div class="font-mono text-slate-700">{{ $order->transaction_id ?: '—' }}</div>
                                    <div class="text-slate-400 mt-0.5">
                                        {{ $order->payment_method ? strtoupper($order->payment_method) : 'Razorpay' }}
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-xs">
                                    @if ($isVerified)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 font-semibold">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                                            Verified
                                        </span>
                                    @elseif ($order->payment_status === 'paid')
                                        <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200 font-semibold">
                                            No Signature
                                        </span>
                                    @else
                                        <span class="text-slate-400">Not verified</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4">
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider border {{ $paymentBadge($order->payment_status) }}">
                                        {{ $order->payment_status }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-right" onclick="event.stopPropagation()">
                                    <a href="{{ $orderUrl }}"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-indigo-600 bg-indigo-50 hover:bg-indigo-600 hover:text-white rounded-lg transition-all">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14"
                                            viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                            stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z" />
                                            <circle cx="12" cy="12" r="3" />
                                        </svg>
                                        View
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-12 text-center text-sm text-slate-500">
                                    No orders found{{ request()->hasAny(['search', 'status', 'type']) ? ' matching your filters' : '' }}.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                @if ($orders->hasPages())
                    <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/50">
                        {{ $orders->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
