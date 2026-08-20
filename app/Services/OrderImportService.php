<?php

namespace App\Services;

use App\DTOs\OrderLineData;
use App\Models\Customer;
use App\Models\ImportError;
use App\Models\Order;
use App\Models\OrderProduct;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class OrderImportService
{
    private const BATCH_SIZE = 1000;
    private const ERROR_BATCH_SIZE = 1000;

    public function __construct(
        private readonly OrderLineParser $parser
    ) {
    }

    public function import(
        string $filePath,
        ?string $sourceFile = null
    ): array {
        $sourceFile ??= basename($filePath);

        $handle = fopen($filePath, 'rb');

        if ($handle === false) {
            throw new RuntimeException(
                'Unable to open import file.'
            );
        }

        $processedLines = 0;
        $invalidLines = 0;

        $batch = [];
        $errorBatch = [];

        try {
            while (($line = fgets($handle)) !== false) {
                $processedLines++;

                try {
                    $batch[] = $this->parser->parse($line);
                } catch (InvalidArgumentException $exception) {
                    $invalidLines++;

                    $errorBatch[] = [
                        'source_file' => $sourceFile,
                        'line_number' => $processedLines,
                        'raw_line' => rtrim($line, "\r\n"),
                        'error_message' => $exception->getMessage(),
                        'created_at' => now(),
                    ];

                    if (count($errorBatch) >= self::ERROR_BATCH_SIZE) {
                        ImportError::insert($errorBatch);

                        $errorBatch = [];
                    }

                    logger()->warning(
                        'Invalid legacy file line.',
                        [
                            'file' => $sourceFile,
                            'line' => $processedLines,
                            'error' => $exception->getMessage(),
                        ]
                    );

                    continue;
                }

                if (count($batch) >= self::BATCH_SIZE) {
                    $this->persistBatch($batch);

                    $batch = [];
                }
            }

            // Persiste último lote de registros válidos.
            if ($batch !== []) {
                $this->persistBatch($batch);
            }

            // Persiste último lote parcial de erros.
            if ($errorBatch !== []) {
                ImportError::insert($errorBatch);
            }
        } finally {
            fclose($handle);
        }

        return [
            'processed_lines' => $processedLines,
            'invalid_lines' => $invalidLines,
            'valid_lines' => $processedLines - $invalidLines,
        ];
    }

    /**
     * @param OrderLineData[] $batch
     */
    private function persistBatch(array $batch): void
    {
        DB::transaction(function () use ($batch) {
            $now = now();

            /*
             * 1. Identifica clientes únicos do lote.
             */
            $customers = [];

            foreach ($batch as $data) {
                $customers[$data->customerId] = [
                    'external_id' => $data->customerId,
                    'name' => $data->customerName,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            /*
             * 2. Insere ou atualiza clientes em uma única operação.
             */
            Customer::upsert(
                array_values($customers),
                ['external_id'],
                ['name', 'updated_at']
            );

            /*
             * Precisamos dos IDs internos para criar os pedidos.
             */
            $customerIds = Customer::query()
                ->whereIn('external_id', array_keys($customers))
                ->pluck('id', 'external_id')
                ->all();

            /*
             * 3. Identifica pedidos únicos do lote.
             */
            $orders = [];

            foreach ($batch as $data) {
                $orders[$data->orderId] = [
                    'external_id' => $data->orderId,
                    'customer_id' => $customerIds[$data->customerId],
                    'purchase_date' => $data->purchaseDate->format('Y-m-d'),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            /*
             * 4. Insere ou atualiza pedidos em lote.
             */
            Order::upsert(
                array_values($orders),
                ['external_id'],
                [
                    'customer_id',
                    'purchase_date',
                    'updated_at',
                ]
            );

            /*
             * Precisamos dos IDs internos dos pedidos
             * para relacionar os produtos.
             */
            $orderIds = Order::query()
                ->whereIn('external_id', array_keys($orders))
                ->pluck('id', 'external_id')
                ->all();

            /*
             * 5. Monta todos os produtos do lote.
             */
            $products = [];

            foreach ($batch as $data) {
                $products[] = [
                    'order_id' => $orderIds[$data->orderId],
                    'product_id' => $data->productId,
                    'value' => $data->productValue,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            /*
             * 6. Um único INSERT para os produtos do lote.
             */
            OrderProduct::insert($products);
        });
    }
}