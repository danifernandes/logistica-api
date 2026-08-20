<?php

namespace App\DTOs;

use Carbon\Carbon;

readonly class OrderLineData
{
    public function __construct(
        public int $customerId,
        public string $customerName,
        public int $orderId,
        public int $productId,
        public string $productValue,
        public Carbon $purchaseDate,
    ) {
    }
}