<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class OrderImportApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_imports_a_valid_legacy_file(): void
    {
        $content =
            str_pad('41', 10, '0', STR_PAD_LEFT) .
            str_pad('Dr. Dexter Rolfson', 45, ' ', STR_PAD_LEFT) .
            str_pad('437', 10, '0', STR_PAD_LEFT) .
            str_pad('2', 10, '0', STR_PAD_LEFT) .
            str_pad('178.38', 12, ' ', STR_PAD_LEFT) .
            '20210518';

        $file = UploadedFile::fake()->createWithContent(
            'orders.txt',
            $content
        );

        $response = $this->postJson('/api/orders/import', [
            'file' => $file,
        ]);

        $response
            ->assertOk()
            ->assertJson([
                'message' => 'File processed successfully.',
                'data' => [
                    'processed_lines' => 1,
                    'invalid_lines' => 0,
                    'valid_lines' => 1,
                ],
            ]);

        $this->assertDatabaseHas('customers', [
            'external_id' => 41,
            'name' => 'Dr. Dexter Rolfson',
        ]);

        $this->assertDatabaseHas('orders', [
            'external_id' => 437,
        ]);

        $this->assertDatabaseHas('order_products', [
            'product_id' => 2,
            'value' => '178.38',
        ]);
    }

    public function test_it_rejects_request_without_file(): void
    {
        $response = $this->postJson('/api/orders/import');

        $response
            ->assertStatus(422)
            ->assertJsonValidationErrors('file');
    }

    public function test_it_skips_invalid_lines_and_continues_processing(): void
    {
        $validLine =
            str_pad('41', 10, '0', STR_PAD_LEFT) .
            str_pad('Dr. Dexter Rolfson', 45, ' ', STR_PAD_LEFT) .
            str_pad('437', 10, '0', STR_PAD_LEFT) .
            str_pad('2', 10, '0', STR_PAD_LEFT) .
            str_pad('178.38', 12, ' ', STR_PAD_LEFT) .
            '20210518';

        $invalidLine =
            '00000000AB' .
            str_pad('Invalid Customer', 45, ' ', STR_PAD_LEFT) .
            '0000000438' .
            '0000000003' .
            str_pad('100.00', 12, ' ', STR_PAD_LEFT) .
            '20210519';

        $file = UploadedFile::fake()->createWithContent(
            'orders.txt',
            $validLine . PHP_EOL . $invalidLine
        );

        $response = $this->postJson('/api/orders/import', [
            'file' => $file,
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.processed_lines', 2)
            ->assertJsonPath('data.valid_lines', 1)
            ->assertJsonPath('data.invalid_lines', 1);

        $this->assertDatabaseCount('customers', 1);
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('order_products', 1);

        // Verifica se a linha inválida foi registrada
        $this->assertDatabaseHas('import_errors', [
            'source_file' => 'orders.txt',
            'line_number' => 2,
            'error_message' => 'Invalid customer ID.',
        ]);
    }

    public function test_it_groups_multiple_products_under_same_order(): void
    {
        $firstLine =
            str_pad('1', 10, '0', STR_PAD_LEFT) .
            str_pad('Zarelli', 45, ' ', STR_PAD_LEFT) .
            str_pad('123', 10, '0', STR_PAD_LEFT) .
            str_pad('111', 10, '0', STR_PAD_LEFT) .
            str_pad('512.24', 12, ' ', STR_PAD_LEFT) .
            '20211201';

        $secondLine =
            str_pad('1', 10, '0', STR_PAD_LEFT) .
            str_pad('Zarelli', 45, ' ', STR_PAD_LEFT) .
            str_pad('123', 10, '0', STR_PAD_LEFT) .
            str_pad('122', 10, '0', STR_PAD_LEFT) .
            str_pad('512.24', 12, ' ', STR_PAD_LEFT) .
            '20211201';

        $file = UploadedFile::fake()->createWithContent(
            'orders.txt',
            $firstLine . PHP_EOL . $secondLine
        );

        $response = $this->postJson('/api/orders/import', [
            'file' => $file,
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.processed_lines', 2)
            ->assertJsonPath('data.valid_lines', 2);

        $this->assertDatabaseCount('customers', 1);
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('order_products', 2);

        $response = $this->getJson('/api/orders?order_id=123');

        $response
            ->assertOk()
            ->assertJsonPath('0.user id', 1)
            ->assertJsonPath('0.orders.0.order id', 123)
            ->assertJsonPath('0.orders.0.total', '1024.48');

        $this->assertCount(
            2,
            $response->json('0.orders.0.products')
        );
    }

    public function test_it_processes_more_than_one_batch(): void
    {
        $content = '';

        for ($i = 1; $i <= 1001; $i++) {
            $content .=
                str_pad((string) $i, 10, '0', STR_PAD_LEFT) .
                str_pad("Customer {$i}", 45, ' ', STR_PAD_LEFT) .
                str_pad((string) $i, 10, '0', STR_PAD_LEFT) .
                str_pad((string) $i, 10, '0', STR_PAD_LEFT) .
                str_pad('10.00', 12, ' ', STR_PAD_LEFT) .
                '20211201';

            if ($i < 1001) {
                $content .= PHP_EOL;
            }
        }

        $file = UploadedFile::fake()->createWithContent(
            'orders.txt',
            $content
        );

        $response = $this->postJson('/api/orders/import', [
            'file' => $file,
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.processed_lines', 1001)
            ->assertJsonPath('data.valid_lines', 1001)
            ->assertJsonPath('data.invalid_lines', 0);

        $this->assertDatabaseCount('customers', 1001);
        $this->assertDatabaseCount('orders', 1001);
        $this->assertDatabaseCount('order_products', 1001);
    }
}