@extends('admin/layout/app')
@section('title', 'Order #' . $order->id . ' Details')

@section('header')
    @php
        $paymentBadge = match (strtolower($order->payment_status)) {
            'paid' => 'bg-emerald-100 text-emerald-700 border-emerald-200',
            'pending' => 'bg-amber-100 text-amber-700 border-amber-200',
            'failed' => 'bg-red-100 text-red-700 border-red-200',
            'refunded' => 'bg-purple-100 text-purple-700 border-purple-200',
            default => 'bg-slate-100 text-slate-700 border-slate-200',
        };
    @endphp
    <header class="h-20 bg-white border-b border-slate-200 flex items-center justify-between px-8 shrink-0 gap-4">
        <div class="flex items-center gap-4 min-w-0">
            <a href="{{ route('admin.orders.index') }}"
                class="p-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 hover:text-indigo-600 transition-all shrink-0"
                title="Back to Orders">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="m15 18-6-6 6-6" />
                </svg>
            </a>
            <div class="min-w-0">
                <h2 class="text-lg font-bold text-slate-900 truncate">
                    Order #{{ $order->id }}
                    @if ($order->order_number)
                        <span class="text-slate-400 font-medium text-sm">({{ $order->order_number }})</span>
                    @endif
                </h2>
                <nav class="flex" aria-label="Breadcrumb">
                    <ol class="inline-flex items-center space-x-1 md:space-x-2">
                        <li>
                            <a href="{{ route('admin.orders.index') }}"
                                class="text-[10px] font-medium text-slate-500 hover:text-indigo-600 uppercase tracking-wider">Orders</a>
                        </li>
                        <li aria-current="page">
                            <div class="flex items-center">
                                <svg class="w-2 h-2 text-slate-400 mx-1" aria-hidden="true"
                                    xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 6 10">
                                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                                        stroke-width="2" d="m1 9 4-4-4-4" />
                                </svg>
                                <span class="text-[10px] font-medium text-slate-500 uppercase tracking-wider">
                                    Order #{{ $order->id }}
                                </span>
                            </div>
                        </li>
                    </ol>
                </nav>
            </div>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <span class="px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider border {{ $paymentBadge }}">
                {{ $order->payment_status }}
            </span>
        </div>
    </header>
@endsection

@section('content')
    <div class="flex-1 overflow-y-auto p-8">
        <div class="max-w-7xl mx-auto grid grid-cols-1 lg:grid-cols-3 gap-6">

            {{-- Left Column: Items & Payment Breakdown --}}
            <div class="lg:col-span-2 space-y-6">

                {{-- Purchased Items --}}
                <section class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                        <div>
                            <h3 class="text-base font-bold text-slate-900">Purchased Items</h3>
                            <p class="text-xs text-slate-500">{{ $order->items->count() }} item(s) in this order</p>
                        </div>
                        <span class="text-lg font-bold text-slate-900">₹{{ number_format((float) $order->final_amount, 2) }}</span>
                    </div>
                    <div class="divide-y divide-slate-100">
                        @forelse ($order->items as $item)
                            <div class="p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                <div class="space-y-1 min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h4 class="font-bold text-slate-900 text-base">
                                            {{ $item->course->title ?? 'Deleted Item' }}
                                        </h4>
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider {{ ($item->course->type ?? '') === 'Test-Series' ? 'bg-purple-50 text-purple-700' : 'bg-blue-50 text-blue-700' }}">
                                            {{ $item->course->type ?? 'Item' }}
                                        </span>
                                        @if ($item->course?->trashed())
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-red-50 text-red-700">
                                                Deleted
                                            </span>
                                        @endif
                                    </div>
                                    <p class="text-xs text-slate-500">
                                        Category: {{ $item->course?->category?->name ?? 'N/A' }}
                                        · Item ID: #{{ $item->course_id }}
                                    </p>
                                </div>
                                <div class="text-left sm:text-right shrink-0">
                                    <div class="text-base font-bold text-slate-900">₹{{ number_format((float) $item->final_price, 2) }}</div>
                                    <div class="text-xs text-slate-500">
                                        Base ₹{{ number_format((float) $item->price, 2) }}
                                        @if ((float) $item->dis_price > 0)
                                            · Disc -₹{{ number_format((float) $item->dis_price, 2) }}
                                        @endif
                                        @if ((float) $item->gst_price > 0)
                                            · GST ₹{{ number_format((float) $item->gst_price, 2) }}
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="p-8 text-center text-sm text-slate-500">No items found for this order.</div>
                        @endforelse
                    </div>

                    {{-- Price Summary Footer --}}
                    <div class="bg-slate-50/70 border-t border-slate-100 px-6 py-4 space-y-2 text-sm">
                        <div class="flex justify-between text-slate-600">
                            <span>Subtotal</span>
                            <span>₹{{ number_format((float) $order->total_amount, 2) }}</span>
                        </div>
                        <div class="flex justify-between text-emerald-600">
                            <span>Discount</span>
                            <span>-₹{{ number_format((float) $order->dis_amount, 2) }}</span>
                        </div>
                        <div class="flex justify-between text-slate-600">
                            <span>GST</span>
                            <span>₹{{ number_format((float) $order->gst_amount, 2) }}</span>
                        </div>
                        <div class="flex justify-between font-bold text-slate-900 text-base pt-2 border-t border-slate-200">
                            <span>Final Amount</span>
                            <span>₹{{ number_format((float) $order->final_amount, 2) }}</span>
                        </div>
                    </div>
                </section>

                {{-- Payment & Razorpay Validation --}}
                <section class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                        <div>
                            <h3 class="text-base font-bold text-slate-900">Payment & Validation Details</h3>
                            <p class="text-xs text-slate-500">Gateway IDs, signature verification, and timestamps.</p>
                        </div>
                        @if (!empty($order->signature))
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-bold">
                                <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                                Signature Verified
                            </span>
                        @elseif ($order->payment_status === 'paid')
                            <span class="px-2.5 py-1 rounded-full bg-amber-50 text-amber-700 border border-amber-200 text-xs font-bold">
                                No Signature Stored
                            </span>
                        @else
                            <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-600 text-xs font-bold">
                                Not Verified
                            </span>
                        @endif
                    </div>

                    <div class="px-6 py-2 divide-y divide-slate-100 text-sm">
                        <div class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Order Number</span>
                            <span class="font-medium text-slate-900">{{ $order->order_number ?: 'N/A' }}</span>
                        </div>
                        <div class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Payment Method</span>
                            <span class="font-medium text-slate-900">{{ $order->payment_method ? strtoupper($order->payment_method) : 'Razorpay' }}</span>
                        </div>
                        <div class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Razorpay Order ID</span>
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="font-mono text-xs text-slate-900 break-all">{{ $order->razorpay_order_id ?: 'Not available' }}</span>
                                @if ($order->razorpay_order_id)
                                    <button type="button" data-copy="{{ $order->razorpay_order_id }}"
                                        onclick="copyVal(this.dataset.copy)"
                                        class="text-xs font-semibold text-indigo-600 hover:underline shrink-0">Copy</button>
                                @endif
                            </div>
                        </div>
                        <div class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Transaction / Payment ID</span>
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="font-mono text-xs text-slate-900 break-all">{{ $order->transaction_id ?: 'Not available' }}</span>
                                @if ($order->transaction_id)
                                    <button type="button" data-copy="{{ $order->transaction_id }}"
                                        onclick="copyVal(this.dataset.copy)"
                                        class="text-xs font-semibold text-indigo-600 hover:underline shrink-0">Copy</button>
                                @endif
                            </div>
                        </div>
                        <div class="py-3 flex flex-col sm:flex-row sm:items-start justify-between gap-2">
                            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 shrink-0">Razorpay Signature</span>
                            <div class="flex items-start gap-2 min-w-0 sm:justify-end">
                                <span class="font-mono text-xs text-slate-900 break-all sm:text-right">{{ $order->signature ?: 'Not available' }}</span>
                                @if ($order->signature)
                                    <button type="button" data-copy="{{ $order->signature }}"
                                        onclick="copyVal(this.dataset.copy)"
                                        class="text-xs font-semibold text-indigo-600 hover:underline shrink-0">Copy</button>
                                @endif
                            </div>
                        </div>
                        <div class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Order Created At</span>
                            <span class="font-medium text-slate-900">{{ $order->created_at?->format('d M Y, h:i A') ?? 'N/A' }}</span>
                        </div>
                        <div class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Paid At</span>
                            <span class="font-medium text-slate-900">{{ $order->paid_at?->format('d M Y, h:i A') ?? 'Not recorded' }}</span>
                        </div>
                        <div class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Last Updated</span>
                            <span class="font-medium text-slate-900">{{ $order->updated_at?->format('d M Y, h:i A') ?? 'N/A' }}</span>
                        </div>
                    </div>
                </section>
            </div>

            {{-- Right Column: Student Details --}}
            <div class="space-y-6">
                <section class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-5">
                    <div class="flex items-center justify-between">
                        <h3 class="text-base font-bold text-slate-900">Student Details</h3>
                        @if ($order->user)
                            <a href="{{ route('admin.users.show', $order->user->id) }}"
                                class="text-xs font-semibold text-indigo-600 hover:underline">
                                View Full Profile →
                            </a>
                        @endif
                    </div>

                    @if ($order->user)
                        <div class="flex items-center gap-3">
                            <img src="https://api.dicebear.com/7.x/avataaars/svg?seed={{ urlencode($order->user->name ?? 'User') }}"
                                alt="{{ $order->user->name }}"
                                class="w-14 h-14 rounded-2xl bg-indigo-50 border border-slate-200 shrink-0">
                            <div class="min-w-0">
                                <h4 class="font-bold text-slate-900 truncate">{{ $order->user->name }}</h4>
                                <p class="text-xs text-slate-500 truncate">{{ $order->user->email }}</p>
                                <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-indigo-50 text-indigo-700">
                                    User #{{ $order->user->id }}
                                </span>
                            </div>
                        </div>

                        <div class="divide-y divide-slate-100 text-sm">
                            <div class="py-2.5 flex justify-between gap-3">
                                <span class="text-slate-500">Phone</span>
                                <span class="font-medium text-slate-900">{{ $order->user->phone ?? 'N/A' }}</span>
                            </div>
                            <div class="py-2.5 flex justify-between gap-3">
                                <span class="text-slate-500">Gender</span>
                                <span class="font-medium text-slate-900">{{ $order->user->gender ? ucfirst($order->user->gender) : 'N/A' }}</span>
                            </div>
                            <div class="py-2.5 flex justify-between gap-3">
                                <span class="text-slate-500">Role</span>
                                <span class="font-medium text-slate-900 uppercase text-xs">{{ $order->user->role ?? 'user' }}</span>
                            </div>
                            <div class="py-2.5 flex justify-between gap-3">
                                <span class="text-slate-500">Joined</span>
                                <span class="font-medium text-slate-900">{{ $order->user->created_at?->format('d M Y') ?? 'N/A' }}</span>
                            </div>
                            <div class="py-2.5 flex justify-between gap-3">
                                <span class="text-slate-500">Email Verified</span>
                                <span class="font-medium {{ $order->user->email_verified_at ? 'text-emerald-600' : 'text-slate-400' }}">
                                    {{ $order->user->email_verified_at ? $order->user->email_verified_at->format('d M Y') : 'No' }}
                                </span>
                            </div>
                            <div class="py-2.5 flex justify-between gap-3">
                                <span class="text-slate-500">Total Orders</span>
                                <span class="font-semibold text-slate-900">
                                    {{ $order->user->paid_orders_count }} paid / {{ $order->user->orders_count }} total
                                </span>
                            </div>
                            <div class="py-2.5 flex justify-between gap-3">
                                <span class="text-slate-500">Subscriptions</span>
                                <span class="font-semibold text-slate-900">{{ $order->user->subscriptions_count }}</span>
                            </div>
                        </div>

                        <a href="{{ route('admin.users.show', $order->user->id) }}"
                            class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-xl transition-all">
                            Open Student Profile & All Orders
                        </a>
                    @else
                        <p class="text-sm text-slate-500">The student account associated with this order no longer exists.</p>
                    @endif
                </section>
            </div>

        </div>
    </div>
@endsection

@push('script')
    <script>
        function copyVal(text) {
            navigator.clipboard.writeText(text).then(() => {
                sweet('success', 'Copied to clipboard.');
            });
        }
    </script>
@endpush
