@extends('admin/layout/app')
@section('title', $student->name . ' - Student Details')

@section('header')
    <header class="h-20 bg-white border-b border-slate-200 flex items-center justify-between px-8 shrink-0 gap-4">
        <div class="flex items-center gap-4 min-w-0">
            <a href="{{ route('admin.users.index') }}"
                class="p-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 hover:text-indigo-600 transition-all shrink-0"
                title="Back to Students">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="m15 18-6-6 6-6" />
                </svg>
            </a>
            <div class="min-w-0">
                <h2 class="text-lg font-bold text-slate-900 truncate">{{ $student->name }}</h2>
                <nav class="flex" aria-label="Breadcrumb">
                    <ol class="inline-flex items-center space-x-1 md:space-x-2">
                        <li>
                            <a href="{{ route('admin.users.index') }}"
                                class="text-[10px] font-medium text-slate-500 hover:text-indigo-600 uppercase tracking-wider">Students</a>
                        </li>
                        <li aria-current="page">
                            <div class="flex items-center">
                                <svg class="w-2 h-2 text-slate-400 mx-1" aria-hidden="true"
                                    xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 6 10">
                                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                                        stroke-width="2" d="m1 9 4-4-4-4" />
                                </svg>
                                <span class="text-[10px] font-medium text-slate-500 uppercase tracking-wider">
                                    Order & Profile Details
                                </span>
                            </div>
                        </li>
                    </ol>
                </nav>
            </div>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <span class="px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-indigo-50 text-indigo-700">
                {{ $student->role ?? 'user' }}
            </span>
            <span class="px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-emerald-100 text-emerald-700">
                Active
            </span>
        </div>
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

            {{-- Student Profile Card --}}
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
                    <div class="flex items-center gap-4">
                        <img src="https://api.dicebear.com/7.x/avataaars/svg?seed={{ urlencode($student->name ?? 'User') }}"
                            alt="{{ $student->name }}"
                            class="w-16 h-16 rounded-2xl bg-indigo-50 border border-slate-200 shrink-0">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-xl font-bold text-slate-900">{{ $student->name }}</h3>
                                <span class="text-xs font-semibold text-slate-400">#{{ $student->id }}</span>
                            </div>
                            <p class="text-sm text-slate-600 mt-0.5">{{ $student->email }}</p>
                            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 mt-2 text-xs text-slate-500">
                                <span><strong class="text-slate-700">Phone:</strong> {{ $student->phone ?? 'N/A' }}</span>
                                <span><strong class="text-slate-700">Gender:</strong> {{ $student->gender ? ucfirst($student->gender) : 'N/A' }}</span>
                                <span><strong class="text-slate-700">Joined:</strong> {{ $student->created_at?->format('d M Y, h:i A') ?? 'N/A' }}</span>
                                <span>
                                    <strong class="text-slate-700">Email Verified:</strong>
                                    @if ($student->email_verified_at)
                                        <span class="text-emerald-600 font-semibold">Yes ({{ $student->email_verified_at->format('d M Y') }})</span>
                                    @else
                                        <span class="text-slate-400">Not verified</span>
                                    @endif
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- KPI Summary Cards --}}
            <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
                <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Orders</p>
                    <p class="text-2xl font-bold text-slate-900 mt-1">{{ $summary['total_orders'] }}</p>
                    <p class="text-xs text-slate-500 mt-1">
                        {{ $summary['paid_orders'] }} paid · {{ $summary['pending_orders'] }} pending · {{ $summary['failed_orders'] }} failed
                    </p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Spent</p>
                    <p class="text-2xl font-bold text-emerald-600 mt-1">₹{{ number_format($summary['total_spent'], 2) }}</p>
                    <p class="text-xs text-slate-500 mt-1">Orders ₹{{ number_format($summary['orders_spent'], 0) }} · Sub ₹{{ number_format($summary['subscriptions_spent'], 0) }}</p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Paid Purchases</p>
                    <p class="text-2xl font-bold text-indigo-600 mt-1">{{ $summary['paid_orders'] }}</p>
                    <p class="text-xs text-slate-500 mt-1">Courses & Test Series</p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Active Subscriptions</p>
                    <p class="text-2xl font-bold text-amber-600 mt-1">{{ $summary['active_subscriptions'] }}</p>
                    <p class="text-xs text-slate-500 mt-1">{{ $summary['total_subscriptions'] }} total subscription(s)</p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Quiz Attempts</p>
                    <p class="text-2xl font-bold text-slate-900 mt-1">{{ $summary['quiz_attempts'] }}</p>
                    <p class="text-xs text-slate-500 mt-1">Submitted tests</p>
                </div>
            </div>

            {{-- Section Tabs --}}
            <div class="flex flex-wrap items-center gap-2 border-b border-slate-200 pb-3">
                <button type="button" data-tab="all" onclick="switchStudentTab('all')"
                    class="student-tab px-4 py-2 rounded-xl text-sm font-semibold bg-indigo-600 text-white transition-all">
                    All Details
                </button>
                <button type="button" data-tab="orders" onclick="switchStudentTab('orders')"
                    class="student-tab px-4 py-2 rounded-xl text-sm font-semibold bg-white text-slate-600 border border-slate-200 hover:bg-slate-50 transition-all">
                    Orders ({{ $student->orders->count() }})
                </button>
                <button type="button" data-tab="subscriptions" onclick="switchStudentTab('subscriptions')"
                    class="student-tab px-4 py-2 rounded-xl text-sm font-semibold bg-white text-slate-600 border border-slate-200 hover:bg-slate-50 transition-all">
                    Subscriptions ({{ $student->subscriptions->count() }})
                </button>
                <button type="button" data-tab="attempts" onclick="switchStudentTab('attempts')"
                    class="student-tab px-4 py-2 rounded-xl text-sm font-semibold bg-white text-slate-600 border border-slate-200 hover:bg-slate-50 transition-all">
                    Quiz Attempts ({{ $student->quizAttempts->count() }})
                </button>
            </div>

            {{-- 1. Orders (Courses & Test Series) --}}
            <section id="section-orders" class="student-section bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Course & Test Series Orders</h3>
                        <p class="text-xs text-slate-500">All orders, Razorpay payment IDs, signature validation, and amounts.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5">
                        @foreach (['all' => 'All', 'paid' => 'Paid', 'pending' => 'Pending', 'failed' => 'Failed', 'refunded' => 'Refunded'] as $val => $label)
                            <button type="button" data-order-filter="{{ $val }}" onclick="filterOrders('{{ $val }}')"
                                class="order-filter-btn px-3 py-1 rounded-lg text-xs font-semibold transition-all {{ $val === 'all' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>
                </div>

                @if ($student->orders->isEmpty())
                    <div class="p-10 text-center text-sm text-slate-500">
                        This student has not placed any course or test series orders yet.
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider bg-slate-50 border-b border-slate-100">
                                    <th class="px-6 py-3">Order</th>
                                    <th class="px-6 py-3">Item / Type</th>
                                    <th class="px-6 py-3">Amount</th>
                                    <th class="px-6 py-3">Payment ID / Method</th>
                                    <th class="px-6 py-3">Validation</th>
                                    <th class="px-6 py-3">Status</th>
                                    <th class="px-6 py-3 text-right">Details</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($student->orders as $order)
                                    @php
                                        $isVerified = !empty($order->signature);
                                    @endphp
                                    <tr class="order-row hover:bg-slate-50 transition-colors" data-status="{{ strtolower($order->payment_status) }}">
                                        <td class="px-6 py-4 text-sm">
                                            <div class="font-semibold text-slate-900">#{{ $order->id }}</div>
                                            <div class="text-xs text-slate-500">{{ $order->order_number ?: 'N/A' }}</div>
                                            <div class="text-[11px] text-slate-400 mt-0.5">{{ $order->created_at?->format('d M Y, h:i A') }}</div>
                                        </td>
                                        <td class="px-6 py-4 text-sm">
                                            @forelse ($order->items as $item)
                                                <div class="flex flex-col gap-0.5 mb-1 last:mb-0">
                                                    <span class="font-semibold text-slate-800">{{ $item->course->title ?? 'Deleted Item' }}</span>
                                                    <div class="flex flex-wrap items-center gap-1.5">
                                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider {{ ($item->course->type ?? '') === 'Test-Series' ? 'bg-purple-50 text-purple-700' : 'bg-blue-50 text-blue-700' }}">
                                                            {{ $item->course->type ?? 'Item' }}
                                                        </span>
                                                        @if ($item->course?->category)
                                                            <span class="text-[11px] text-slate-500">{{ $item->course->category->name }}</span>
                                                        @endif
                                                    </div>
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
                                            @if ((float) $order->gst_amount > 0)
                                                <div class="text-[11px] text-slate-500">GST: ₹{{ number_format((float) $order->gst_amount, 2) }}</div>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 text-xs">
                                            <div class="font-mono text-slate-700">{{ $order->transaction_id ?: '—' }}</div>
                                            <div class="text-slate-400 mt-0.5">
                                                {{ $order->payment_method ? strtoupper($order->payment_method) : 'Razorpay' }}
                                                @if ($order->razorpay_order_id)
                                                    · <span class="font-mono">{{ \Illuminate\Support\Str::limit($order->razorpay_order_id, 18) }}</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 text-xs">
                                            @if ($isVerified)
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 font-semibold">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                                                    Verified
                                                </span>
                                            @elseif ($order->payment_status === 'paid')
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200 font-semibold">
                                                    No Signature
                                                </span>
                                            @else
                                                <span class="text-slate-400">Not verified</span>
                                            @endif
                                            @if ($order->paid_at)
                                                <div class="text-[10px] text-slate-400 mt-1">Paid: {{ $order->paid_at->format('d M Y, h:i A') }}</div>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4">
                                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider border {{ $paymentBadge($order->payment_status) }}">
                                                {{ $order->payment_status }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-right">
                                            <button type="button" onclick="openOrderModal({{ $order->id }})"
                                                class="px-3 py-1.5 rounded-lg text-xs font-semibold text-indigo-600 bg-indigo-50 hover:bg-indigo-600 hover:text-white transition-all">
                                                View
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            {{-- 2. Subscriptions & Validity --}}
            <section id="section-subscriptions" class="student-section bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100">
                    <h3 class="text-base font-bold text-slate-900">Subscriptions & Validity</h3>
                    <p class="text-xs text-slate-500">Plan duration, payment verification, start/expiry dates, and active validity status.</p>
                </div>

                @if ($student->subscriptions->isEmpty())
                    <div class="p-10 text-center text-sm text-slate-500">
                        This student has no subscription records.
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider bg-slate-50 border-b border-slate-100">
                                    <th class="px-6 py-3">Plan & Exam</th>
                                    <th class="px-6 py-3">Amount</th>
                                    <th class="px-6 py-3">Validity Period</th>
                                    <th class="px-6 py-3">Validity Status</th>
                                    <th class="px-6 py-3">Payment / Validation</th>
                                    <th class="px-6 py-3">Payment Status</th>
                                    <th class="px-6 py-3 text-right">Details</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($student->subscriptions as $sub)
                                    @php
                                        $isPaid = $sub->payment_status === 'paid';
                                        $isFuture = $sub->expires_at && $sub->expires_at->isFuture();
                                        $daysLeft = $sub->expires_at ? (int) now()->diffInDays($sub->expires_at, false) : null;
                                        if (!$isPaid) {
                                            $validityLabel = 'Awaiting Payment';
                                            $validityClass = 'bg-slate-100 text-slate-600';
                                        } elseif (!$sub->status) {
                                            $validityLabel = 'Inactive';
                                            $validityClass = 'bg-red-50 text-red-700';
                                        } elseif ($isFuture) {
                                            $validityLabel = 'Valid (' . max(0, $daysLeft) . 'd left)';
                                            $validityClass = 'bg-emerald-50 text-emerald-700';
                                        } else {
                                            $validityLabel = 'Expired';
                                            $validityClass = 'bg-red-50 text-red-700';
                                        }
                                    @endphp
                                    <tr class="hover:bg-slate-50 transition-colors">
                                        <td class="px-6 py-4 text-sm">
                                            <div class="font-semibold text-slate-900">{{ $sub->subscription_plan->name ?? 'Plan #' . $sub->subscription_plan_id }}</div>
                                            <div class="text-xs text-slate-500">
                                                {{ $sub->subscripton_exam->name ?? 'All Categories' }}
                                                @if ($sub->subscription_plan?->duration_days)
                                                    · {{ $sub->subscription_plan->duration_days }} days
                                                @endif
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 text-sm font-bold text-slate-900">
                                            ₹{{ number_format((float) $sub->final_amount, 2) }}
                                        </td>
                                        <td class="px-6 py-4 text-xs text-slate-600">
                                            <div><strong>Start:</strong> {{ $sub->starts_at?->format('d M Y') ?? '—' }}</div>
                                            <div class="mt-0.5"><strong>Expires:</strong> {{ $sub->expires_at?->format('d M Y') ?? '—' }}</div>
                                        </td>
                                        <td class="px-6 py-4 text-xs">
                                            <span class="px-2.5 py-1 rounded-full font-bold {{ $validityClass }}">
                                                {{ $validityLabel }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-xs">
                                            <div class="font-mono text-slate-700">{{ $sub->transaction_id ?: '—' }}</div>
                                            <div class="mt-0.5">
                                                @if (!empty($sub->signature))
                                                    <span class="text-emerald-600 font-semibold">Signature Verified</span>
                                                @else
                                                    <span class="text-slate-400">No signature</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider border {{ $paymentBadge($sub->payment_status) }}">
                                                {{ $sub->payment_status }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-right">
                                            <button type="button" onclick="openSubscriptionModal({{ $sub->id }})"
                                                class="px-3 py-1.5 rounded-lg text-xs font-semibold text-indigo-600 bg-indigo-50 hover:bg-indigo-600 hover:text-white transition-all">
                                                View
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            {{-- 3. Quiz Attempts --}}
            <section id="section-attempts" class="student-section bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100">
                    <h3 class="text-base font-bold text-slate-900">Quiz Attempts</h3>
                    <p class="text-xs text-slate-500">Submitted test series quizzes and answer breakdown.</p>
                </div>

                @if ($student->quizAttempts->isEmpty())
                    <div class="p-10 text-center text-sm text-slate-500">
                        This student has not attempted any quizzes yet.
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider bg-slate-50 border-b border-slate-100">
                                    <th class="px-6 py-3">Quiz</th>
                                    <th class="px-6 py-3">Test Series</th>
                                    <th class="px-6 py-3">Started</th>
                                    <th class="px-6 py-3">Submitted</th>
                                    <th class="px-6 py-3">Result Breakdown</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($student->quizAttempts as $attempt)
                                    <tr class="hover:bg-slate-50 transition-colors">
                                        <td class="px-6 py-4 text-sm font-semibold text-slate-900">
                                            {{ $attempt->quiz->name ?? 'Quiz #' . $attempt->quiz_id }}
                                        </td>
                                        <td class="px-6 py-4 text-sm text-slate-600">
                                            {{ $attempt->quiz?->course?->title ?? 'N/A' }}
                                        </td>
                                        <td class="px-6 py-4 text-xs text-slate-500">
                                            {{ $attempt->started_at?->format('d M Y, h:i A') ?? '—' }}
                                        </td>
                                        <td class="px-6 py-4 text-xs text-slate-500">
                                            {{ $attempt->submitted_at?->format('d M Y, h:i A') ?? '—' }}
                                        </td>
                                        <td class="px-6 py-4 text-xs">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 font-semibold">
                                                    {{ $attempt->correct_count }} Correct
                                                </span>
                                                <span class="px-2 py-0.5 rounded bg-red-50 text-red-700 font-semibold">
                                                    {{ $attempt->incorrect_count }} Incorrect
                                                </span>
                                                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 font-semibold">
                                                    {{ $attempt->unattempt_count }} Skipped
                                                </span>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

        </div>
    </div>

    {{-- Reusable Payment / Order Detail Modal --}}
    <div id="detailModal"
        class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4"
        onclick="if (event.target === this) closeDetailModal()">
        <div class="bg-white rounded-3xl w-full max-w-2xl max-h-[90vh] overflow-hidden flex flex-col shadow-2xl border border-slate-200">
            <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                <h3 id="detailModalTitle" class="text-lg font-bold text-slate-900">Order Details</h3>
                <button type="button" onclick="closeDetailModal()"
                    class="p-2 hover:bg-slate-100 rounded-full transition-all text-slate-500">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24"
                        fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="18" y1="6" x2="6" y2="18" />
                        <line x1="6" y1="6" x2="18" y2="18" />
                    </svg>
                </button>
            </div>
            <div id="detailModalBody" class="p-6 overflow-y-auto space-y-4 text-sm"></div>
            <div class="p-4 bg-slate-50 border-t border-slate-100 flex justify-end">
                <button type="button" onclick="closeDetailModal()"
                    class="px-5 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-200 rounded-xl transition-all">
                    Close
                </button>
            </div>
        </div>
    </div>
@endsection

@push('script')
    <script>
        window.ordersData = @json($student->orders->keyBy('id'));
        window.subscriptionsData = @json($student->subscriptions->keyBy('id'));

        function switchStudentTab(tab) {
            document.querySelectorAll('.student-tab').forEach(btn => {
                const active = btn.dataset.tab === tab;
                btn.className = active
                    ? 'student-tab px-4 py-2 rounded-xl text-sm font-semibold bg-indigo-600 text-white transition-all'
                    : 'student-tab px-4 py-2 rounded-xl text-sm font-semibold bg-white text-slate-600 border border-slate-200 hover:bg-slate-50 transition-all';
            });

            document.querySelectorAll('.student-section').forEach(sec => {
                sec.classList.toggle('hidden', tab !== 'all' && sec.id !== `section-${tab}`);
            });
        }

        function filterOrders(status) {
            document.querySelectorAll('.order-filter-btn').forEach(btn => {
                const active = btn.dataset.orderFilter === status;
                btn.className = active
                    ? 'order-filter-btn px-3 py-1 rounded-lg text-xs font-semibold transition-all bg-slate-900 text-white'
                    : 'order-filter-btn px-3 py-1 rounded-lg text-xs font-semibold transition-all bg-slate-100 text-slate-600 hover:bg-slate-200';
            });

            document.querySelectorAll('.order-row').forEach(row => {
                row.classList.toggle('hidden', status !== 'all' && row.dataset.status !== status);
            });
        }

        function escapeHtml(value) {
            return String(value ?? '').replace(/[&<>"']/g, ch => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;',
            }[ch]));
        }

        function formatMoney(val) {
            const num = Number(val || 0);
            return '₹' + num.toFixed(2);
        }

        function copyText(text) {
            navigator.clipboard.writeText(text).then(() => {
                sweet('success', 'Copied to clipboard.');
            });
        }

        function detailRow(label, value, mono = false, copyable = false) {
            const display = value ? escapeHtml(value) : '<span class="text-slate-400">Not available</span>';
            const copyBtn = (copyable && value)
                ? `<button type="button" data-copy="${escapeHtml(value)}" onclick="copyText(this.dataset.copy)" class="ml-2 text-[11px] font-semibold text-indigo-600 hover:underline shrink-0">Copy</button>`
                : '';
            return `
                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-1 py-2.5 border-b border-slate-100 last:border-b-0">
                    <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider shrink-0">${escapeHtml(label)}</span>
                    <div class="flex items-start sm:justify-end min-w-0">
                        <span class="text-slate-900 break-all sm:text-right ${mono ? 'font-mono text-xs' : 'font-medium'}">${display}</span>
                        ${copyBtn}
                    </div>
                </div>`;
        }

        function openOrderModal(id) {
            const order = window.ordersData[id];
            if (!order) return;

            document.getElementById('detailModalTitle').textContent = `Order #${order.id} — Payment & Validation Details`;

            const itemsHtml = (order.items || []).map(item => `
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 flex items-center justify-between gap-3">
                    <div>
                        <p class="font-semibold text-slate-900">${escapeHtml(item.course?.title || 'Deleted Item')}</p>
                        <p class="text-xs text-slate-500">${escapeHtml(item.course?.type || 'Item')}${item.course?.category?.name ? ' · ' + escapeHtml(item.course.category.name) : ''}</p>
                    </div>
                    <div class="text-right text-xs">
                        <div class="font-bold text-slate-900 text-sm">${formatMoney(item.final_price)}</div>
                        <div class="text-slate-500">Base: ${formatMoney(item.price)}</div>
                    </div>
                </div>
            `).join('') || '<p class="text-xs text-slate-400">No items attached.</p>';

            document.getElementById('detailModalBody').innerHTML = `
                <div class="space-y-2">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500">Purchased Items</h4>
                    ${itemsHtml}
                </div>
                <div class="bg-slate-50/70 rounded-2xl border border-slate-100 px-4 py-1">
                    ${detailRow('Order Number', order.order_number)}
                    ${detailRow('Payment Status', String(order.payment_status || '').toUpperCase())}
                    ${detailRow('Payment Method', order.payment_method ? String(order.payment_method).toUpperCase() : 'Razorpay')}
                    ${detailRow('Razorpay Order ID', order.razorpay_order_id, true, true)}
                    ${detailRow('Transaction / Payment ID', order.transaction_id, true, true)}
                    ${detailRow('Signature Validation', order.signature ? 'Verified (Signature Present)' : 'Not Verified')}
                    ${order.signature ? detailRow('Razorpay Signature', order.signature, true, true) : ''}
                    ${detailRow('Subtotal', formatMoney(order.total_amount))}
                    ${detailRow('Discount', formatMoney(order.dis_amount))}
                    ${detailRow('GST', formatMoney(order.gst_amount))}
                    ${detailRow('Final Amount', formatMoney(order.final_amount))}
                    ${detailRow('Created At', order.created_at ? new Date(order.created_at).toLocaleString() : null)}
                    ${detailRow('Paid At', order.paid_at ? new Date(order.paid_at).toLocaleString() : null)}
                </div>`;

            document.getElementById('detailModal').classList.remove('hidden');
        }

        function openSubscriptionModal(id) {
            const sub = window.subscriptionsData[id];
            if (!sub) return;

            document.getElementById('detailModalTitle').textContent = `Subscription #${sub.id} — Payment & Validity Details`;

            document.getElementById('detailModalBody').innerHTML = `
                <div class="bg-slate-50/70 rounded-2xl border border-slate-100 px-4 py-1">
                    ${detailRow('Plan Name', sub.subscription_plan?.name || ('Plan #' + sub.subscription_plan_id))}
                    ${detailRow('Exam Category', sub.subscripton_exam?.name || 'All Categories')}
                    ${detailRow('Duration', sub.subscription_plan?.duration_days ? sub.subscription_plan.duration_days + ' days' : 'N/A')}
                    ${detailRow('Starts At', sub.starts_at ? new Date(sub.starts_at).toLocaleString() : null)}
                    ${detailRow('Expires At', sub.expires_at ? new Date(sub.expires_at).toLocaleString() : null)}
                    ${detailRow('Subscription Active Flag', sub.status ? 'Active' : 'Inactive')}
                    ${detailRow('Order Number', sub.order_number)}
                    ${detailRow('Payment Status', String(sub.payment_status || '').toUpperCase())}
                    ${detailRow('Payment Method', sub.payment_method ? String(sub.payment_method).toUpperCase() : 'Razorpay')}
                    ${detailRow('Razorpay Order ID', sub.razorpay_order_id, true, true)}
                    ${detailRow('Transaction / Payment ID', sub.transaction_id, true, true)}
                    ${detailRow('Signature Validation', sub.signature ? 'Verified (Signature Present)' : 'Not Verified')}
                    ${sub.signature ? detailRow('Razorpay Signature', sub.signature, true, true) : ''}
                    ${detailRow('Subtotal', formatMoney(sub.total_amount))}
                    ${detailRow('Discount', formatMoney(sub.dis_amount))}
                    ${detailRow('GST', formatMoney(sub.gst_amount))}
                    ${detailRow('Final Amount', formatMoney(sub.final_amount))}
                </div>`;

            document.getElementById('detailModal').classList.remove('hidden');
        }

        function closeDetailModal() {
            document.getElementById('detailModal').classList.add('hidden');
        }
    </script>
@endpush
