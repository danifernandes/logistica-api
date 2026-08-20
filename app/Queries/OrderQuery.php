<?php

namespace App\Queries;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\LazyCollection;

class OrderQuery
{
    private const CHUNK_SIZE = 500;

    public function stream(array $filters): LazyCollection
    {
        return Customer::query()
            ->whereHas('orders', function (Builder $query) use ($filters) {
                $this->applyFilters($query, $filters);
            })
            ->with([
                'orders' => function ($query) use ($filters) {
                    $this->applyFilters($query, $filters);

                    $query
                        ->with('products')
                        ->withSum('products', 'value');
                },
            ])
            ->lazyById(self::CHUNK_SIZE);
    }

    private function applyFilters(
        $query,
        array $filters
    ): void {
        $query
            ->when(
                isset($filters['order_id']),
                fn ($query) =>
                    $query->where(
                        'external_id',
                        $filters['order_id']
                    )
            )
            ->when(
                isset($filters['start_date']),
                fn ($query) =>
                    $query->whereDate(
                        'purchase_date',
                        '>=',
                        $filters['start_date']
                    )
            )
            ->when(
                isset($filters['end_date']),
                fn ($query) =>
                    $query->whereDate(
                        'purchase_date',
                        '<=',
                        $filters['end_date']
                    )
            );
    }
}