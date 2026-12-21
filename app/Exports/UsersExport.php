<?php

namespace App\Exports;

use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class UsersExport implements FromQuery, WithHeadings, WithMapping
{
    public function __construct(private Builder $users)
    {
    }

    public function query(): Builder
    {
        return $this->users->latest();
    }

    public function headings(): array
    {
        return [
            'ID',
            'Name',
            'Email',
            'Phone',
            'Gender',
            'Orders',
            'Subscriptions',
            'Created At',
        ];
    }

    public function map($user): array
    {
        $orderCount = $user->orders_count;

        return [
            $user->id,
            $user->name,
            $user->email,
            $user->phone,
            $user->gender,
            $orderCount > 0 ? "{$user->paid_orders_count}/{$orderCount} paid" : 'No orders',
            $user->subscriptions_count,
            $user->created_at,
        ];
    }
}
