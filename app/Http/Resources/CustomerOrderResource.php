<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CustomerOrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'user id' => $this->external_id,
            'name' => $this->name,

            'orders' => $this->orders->map(function ($order) {
                return [
                    'order id' => $order->external_id,

                    'total' => number_format(
                        (float) $order->products_sum_value,
                        2,
                        '.',
                        ''
                    ),

                    'date' => $order->purchase_date->format('Y-m-d'),

                    'products' => $order->products->map(function ($product) {
                        return [
                            'product_id' => $product->product_id,

                            'value' => number_format(
                                (float) $product->value,
                                2,
                                '.',
                                ''
                            ),
                        ];
                    })->values()->all(),
                ];
            })->values()->all(),
        ];
    }
}