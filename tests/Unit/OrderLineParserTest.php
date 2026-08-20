<?php

namespace Tests\Unit;

use App\Services\OrderLineParser;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class OrderLineParserTest extends TestCase
{
    private OrderLineParser $parser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->parser = new OrderLineParser();
    }

    public function test_it_parses_a_valid_line(): void
    {
        $line = $this->makeLine();

        $data = $this->parser->parse($line);

        $this->assertSame(41, $data->customerId);
        $this->assertSame('Dr. Dexter Rolfson', $data->customerName);
        $this->assertSame(437, $data->orderId);
        $this->assertSame(2, $data->productId);
        $this->assertSame('178.38', $data->productValue);
        $this->assertSame(
            '2021-05-18',
            $data->purchaseDate->format('Y-m-d')
        );
    }

    public function test_it_rejects_a_line_with_invalid_length(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'Invalid line length. Expected 95 characters.'
        );

        $this->parser->parse('invalid line');
    }

    public function test_it_rejects_an_invalid_customer_id(): void
    {
        $line = $this->makeLine(
            customerId: '00000000AB'
        );

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid customer ID.');

        $this->parser->parse($line);
    }

    public function test_it_rejects_an_invalid_order_id(): void
    {
        $line = $this->makeLine(
            orderId: '0000000ABC'
        );

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid order ID.');

        $this->parser->parse($line);
    }

    public function test_it_rejects_an_invalid_product_id(): void
    {
        $line = $this->makeLine(
            productId: '00000000AB'
        );

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid product ID.');

        $this->parser->parse($line);
    }

    public function test_it_rejects_an_invalid_product_value(): void
    {
        $line = $this->makeLine(
            productValue: 'ABC'
        );

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid product value.');

        $this->parser->parse($line);
    }

    public function test_it_rejects_an_invalid_purchase_date(): void
    {
        $line = $this->makeLine(
            purchaseDate: '20211340'
        );

        $this->expectException(InvalidArgumentException::class);

        $this->parser->parse($line);
    }

    public function test_it_trims_customer_name(): void
    {
        $line = $this->makeLine(
            customerName: 'Otavio'
        );

        $data = $this->parser->parse($line);

        $this->assertSame('Otavio', $data->customerName);
    }

    private function makeLine(
        string $customerId = '0000000041',
        string $customerName = 'Dr. Dexter Rolfson',
        string $orderId = '0000000437',
        string $productId = '0000000002',
        string $productValue = '178.38',
        string $purchaseDate = '20210518',
    ): string {
        return
            str_pad($customerId, 10, '0', STR_PAD_LEFT) .
            str_pad($customerName, 45, ' ', STR_PAD_LEFT) .
            str_pad($orderId, 10, '0', STR_PAD_LEFT) .
            str_pad($productId, 10, '0', STR_PAD_LEFT) .
            str_pad($productValue, 12, ' ', STR_PAD_LEFT) .
            $purchaseDate;
    }
}