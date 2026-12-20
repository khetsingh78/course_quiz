<?php

namespace App\Exports;

use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class OrdersExport implements FromQuery, WithHeadings, WithMapping
{
    public function __construct(private Builder $orders) {}

    public function query(): Builder
    {
        return $this->orders->latest();
    }

    public function headings(): array
    {
        return [
            'Order ID',
            'Order Number',
            'Student',
            'Email',
            'Phone',
            'Items',
            'Item Types',
            'Total Amount',
            'Discount',
            'GST',
            'Final Amount',
            'Payment Method',
            'Payment Status',
            'Transaction ID',
            'Razorpay Order ID',
            'Signature Verified',
            'Paid At',
            'Created At',
        ];
    }

    public function map($order): array
    {
        return [
            $order->id,
            $order->order_number,
            $order->user?->name ?? 'Deleted User',
            $order->user?->email,
            $order->user?->phone,
            $order->items->map(fn ($item) => $item->course?->title ?? 'Deleted Item')->implode('; '),
            $order->items->map(fn ($item) => $item->course?->type ?? 'Item')->unique()->implode('; '),
            $order->total_amount,
            $order->dis_amount,
            $order->gst_amount,
            $order->final_amount,
            strtoupper($order->payment_method ?: 'razorpay'),
            $order->payment_status,
            $order->transaction_id,
            $order->razorpay_order_id,
            $order->signature ? 'Yes' : 'No',
            $order->paid_at,
            $order->created_at,
        ];
    }
}
