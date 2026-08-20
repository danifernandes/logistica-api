<?php

namespace App\Services;

use App\DTOs\OrderLineData;
use Carbon\Carbon;
use InvalidArgumentException;

class OrderLineParser
{
    private const LINE_LENGTH = 95;

    public function parse(string $line): OrderLineData
    {
        $line = rtrim($line, "\r\n");

        if (strlen($line) !== self::LINE_LENGTH) {
            throw new InvalidArgumentException(
                'Invalid line length. Expected 95 characters.'
            );
        }

        $customerId = substr($line, 0, 10);
        $customerName = substr($line, 10, 45);
        $orderId = substr($line, 55, 10);
        $productId = substr($line, 65, 10);
        $productValue = substr($line, 75, 12);
        $purchaseDate = substr($line, 87, 8);

        $this->validateNumericField($customerId, 'customer ID');
        $this->validateNumericField($orderId, 'order ID');
        $this->validateNumericField($productId, 'product ID');

        if (!is_numeric(trim($productValue))) {
            throw new InvalidArgumentException(
                'Invalid product value.'
            );
        }

        $purchaseDate = trim($purchaseDate);

        try {
            $date = Carbon::createFromFormat('Ymd', $purchaseDate);
        } catch (\Throwable) {
            throw new InvalidArgumentException(
                'Invalid purchase date.'
            );
        }

        if ($date->format('Ymd') !== $purchaseDate) {
            throw new InvalidArgumentException(
                'Invalid purchase date.'
            );
        }

        return new OrderLineData(
            customerId: (int) $customerId,
            customerName: trim($customerName),
            orderId: (int) $orderId,
            productId: (int) $productId,
            productValue: trim($productValue),
            purchaseDate: $date,
        );
    }

    private function validateNumericField(
        string $value,
        string $field
    ): void {
        if (!ctype_digit($value)) {
            throw new InvalidArgumentException(
                "Invalid {$field}."
            );
        }
    }
}