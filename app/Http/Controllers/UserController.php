<?php

namespace App\Http\Controllers;

use App\Exports\UsersExport;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $user = $this->filteredUsersQuery($request)
            ->latest()
            ->get();

        return view('admin.user.index', compact('user'));
    }

    private function filteredUsersQuery(Request $request): Builder
    {
        $query = User::query()
            ->withCount([
                'orders',
                'orders as paid_orders_count' => function ($query) {
                    $query->where('payment_status', 'paid');
                },
                'subscriptions',
                'subscriptions as paid_subscriptions_count' => function ($query) {
                    $query->where('payment_status', 'paid');
                },
            ]);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($query) use ($search) {
                $query->where('name', 'like', '%' . $search . '%')
                    ->orWhere('email', 'like', '%' . $search . '%')
                    ->orWhere('phone', 'like', '%' . $search . '%');
            });
        }

        if ($request->input('purchase_status') === 'paid') {
            $query->where(function ($query) {
                $query->whereHas('orders', function ($orders) {
                    $orders->where('payment_status', 'paid');
                })->orWhereHas('subscriptions', function ($subscriptions) {
                    $subscriptions->where('payment_status', 'paid');
                });
            });
        } elseif ($request->input('purchase_status') === 'unpaid') {
            $query->whereDoesntHave('orders', function ($orders) {
                $orders->where('payment_status', 'paid');
            })->whereDoesntHave('subscriptions', function ($subscriptions) {
                $subscriptions->where('payment_status', 'paid');
            });
        }

        return $query;
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $student = User::with([
            'orders' => function ($query) {
                $query->with(['items.course' => function ($courseQuery) {
                    $courseQuery->withTrashed()->with('category');
                }])->latest();
            },
            'subscriptions' => function ($query) {
                $query->with(['subscription_plan', 'subscripton_exam'])->latest();
            },
            'quizAttempts' => function ($query) {
                $query->with(['quiz.course' => function ($courseQuery) {
                    $courseQuery->withTrashed();
                }])->withCount([
                    'answers as correct_count' => fn ($q) => $q->where('is_correct', 1),
                    'answers as incorrect_count' => fn ($q) => $q->where('is_correct', 0),
                    'answers as unattempt_count' => fn ($q) => $q->where('is_correct', 2),
                ])->latest('submitted_at');
            },
        ])->findOrFail($id);

        $paidOrders = $student->orders->where('payment_status', 'paid');
        $paidSubscriptions = $student->subscriptions->where('payment_status', 'paid');

        $summary = [
            'total_orders' => $student->orders->count(),
            'paid_orders' => $paidOrders->count(),
            'pending_orders' => $student->orders->where('payment_status', 'pending')->count(),
            'failed_orders' => $student->orders->where('payment_status', 'failed')->count(),
            'orders_spent' => (float) $paidOrders->sum('final_amount'),
            'subscriptions_spent' => (float) $paidSubscriptions->sum('final_amount'),
            'total_spent' => (float) $paidOrders->sum('final_amount') + (float) $paidSubscriptions->sum('final_amount'),
            'total_subscriptions' => $student->subscriptions->count(),
            'active_subscriptions' => $student->subscriptions->filter(function ($sub) {
                return $sub->payment_status === 'paid'
                    && $sub->status
                    && $sub->expires_at
                    && $sub->expires_at->isFuture();
            })->count(),
            'quiz_attempts' => $student->quizAttempts->count(),
        ];

        return view('admin.user.show', compact('student', 'summary'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }

    public function export(Request $request)
    {
        return Excel::download(new UsersExport($this->filteredUsersQuery($request)), 'users.xlsx');
    }
}
