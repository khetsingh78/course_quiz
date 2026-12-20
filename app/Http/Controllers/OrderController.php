<?php

namespace App\Http\Controllers;

use App\Exports\OrdersExport;
use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class OrderController extends Controller
{
    /**
     * Display a listing of all orders.
     */
    public function index(Request $request)
    {
        $orders = $this->filteredOrdersQuery($request)
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $summary = [
            'total' => Order::count(),
            'paid' => Order::where('payment_status', 'paid')->count(),
            'pending' => Order::where('payment_status', 'pending')->count(),
            'failed' => Order::where('payment_status', 'failed')->count(),
            'refunded' => Order::where('payment_status', 'refunded')->count(),
            'revenue' => (float) Order::where('payment_status', 'paid')->sum('final_amount'),
        ];

        return view('admin.orders.index', compact('orders', 'summary'));
    }

    /**
     * Export all orders matching the current listing filters.
     */
    public function export(Request $request)
    {
        return Excel::download(
            new OrdersExport($this->filteredOrdersQuery($request)),
            'orders.xlsx'
        );
    }

    private function filteredOrdersQuery(Request $request): Builder
    {
        $query = Order::with([
            'user',
            'items.course' => function ($courseQuery) {
                $courseQuery->withTrashed()->with('category');
            },
        ]);

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('id', $search)
                    ->orWhere('order_number', 'like', '%'.$search.'%')
                    ->orWhere('razorpay_order_id', 'like', '%'.$search.'%')
                    ->orWhere('transaction_id', 'like', '%'.$search.'%')
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', '%'.$search.'%')
                            ->orWhere('email', 'like', '%'.$search.'%')
                            ->orWhere('phone', 'like', '%'.$search.'%');
                    })
                    ->orWhereHas('items.course', function ($cq) use ($search) {
                        $cq->withTrashed()->where('title', 'like', '%'.$search.'%');
                    });
            });
        }

        if ($request->filled('status') && in_array($request->status, ['paid', 'pending', 'failed', 'refunded'], true)) {
            $query->where('payment_status', $request->status);
        }

        if ($request->filled('type') && in_array($request->type, ['Course', 'Test-Series'], true)) {
            $type = $request->type;
            $query->whereHas('items.course', function ($cq) use ($type) {
                $cq->withTrashed()->where('type', $type);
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
     * Display the specified order with full payment and user details.
     */
    public function show(Order $order)
    {
        $order->load([
            'user' => function ($query) {
                $query->withCount([
                    'orders',
                    'orders as paid_orders_count' => fn ($q) => $q->where('payment_status', 'paid'),
                    'subscriptions',
                ]);
            },
            'items.course' => function ($courseQuery) {
                $courseQuery->withTrashed()->with('category');
            },
        ]);

        return view('admin.orders.show', compact('order'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Order $order)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Order $order)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Order $order)
    {
        //
    }
}
