<?php

namespace Tests\Feature;

use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderQueryApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_returns_orders_in_expected_format(): void
    {
        $customer = Customer::create([
            'external_id' => 1,
            'name' => 'Zarelli',
        ]);

        $order = $customer->orders()->create([
            'external_id' => 123,
            'purchase_date' => '2021-12-01',
        ]);

        $order->products()->create([
            'product_id' => 111,
            'value' => '512.24',
        ]);

        $order->products()->create([
            'product_id' => 122,
            'value' => '512.24',
        ]);

        $response = $this->getJson('/api/orders');

        $response
            ->assertOk()
            ->assertJson([
                [
                    'user id' => 1,
                    'name' => 'Zarelli',
                    'orders' => [
                        [
                            'order id' => 123,
                            'total' => '1024.48',
                            'date' => '2021-12-01',
                            'products' => [
                                [
                                    'product_id' => 111,
                                    'value' => '512.24',
                                ],
                                [
                                    'product_id' => 122,
                                    'value' => '512.24',
                                ],
                            ],
                        ],
                    ],
                ],
            ]);
    }

    public function test_it_filters_by_order_id(): void
    {
        $customer = Customer::create([
            'external_id' => 1,
            'name' => 'Zarelli',
        ]);

        $customer->orders()->create([
            'external_id' => 123,
            'purchase_date' => '2021-12-01',
        ]);

        $customer->orders()->create([
            'external_id' => 456,
            'purchase_date' => '2021-12-02',
        ]);

        $response = $this->getJson('/api/orders?order_id=123');

        $response
            ->assertOk()
            ->assertJsonPath('0.orders.0.order id', 123);

        $this->assertCount(
            1,
            $response->json('0.orders')
        );
    }

    public function test_it_filters_by_purchase_date_range(): void
    {
        $customer = Customer::create([
            'external_id' => 1,
            'name' => 'Zarelli',
        ]);

        $customer->orders()->create([
            'external_id' => 123,
            'purchase_date' => '2021-12-01',
        ]);

        $customer->orders()->create([
            'external_id' => 456,
            'purchase_date' => '2022-01-10',
        ]);

        $response = $this->getJson(
            '/api/orders?start_date=2021-12-01&end_date=2021-12-31'
        );

        $response
            ->assertOk()
            ->assertJsonPath('0.orders.0.order id', 123);

        $this->assertCount(
            1,
            $response->json('0.orders')
        );
    }

    public function test_it_validates_invalid_date_format(): void
    {
        $response = $this->getJson(
            '/api/orders?start_date=abc'
        );

        $response
            ->assertStatus(422)
            ->assertJsonValidationErrors('start_date');
    }

    public function test_it_rejects_end_date_before_start_date(): void
    {
        $response = $this->getJson(
            '/api/orders?start_date=2022-01-10&end_date=2021-12-01'
        );

        $response
            ->assertStatus(422)
            ->assertJsonValidationErrors('end_date');
    }
}