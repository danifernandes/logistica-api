<?php

namespace App\Http\Controllers;

use App\Http\Resources\CustomerOrderResource;
use App\Queries\OrderQuery;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderQuery $orderQuery
    ) {
    }

    public function index(Request $request): StreamedResponse
    {
        $validated = $request->validate([
            'order_id' => ['nullable', 'integer'],

            'start_date' => [
                'nullable',
                'date_format:Y-m-d',
            ],

            'end_date' => [
                'nullable',
                'date_format:Y-m-d',
                'after_or_equal:start_date',
            ],
        ]);

        return response()->stream(
            function () use ($validated, $request) {
                echo '[';

                $first = true;

                foreach ($this->orderQuery->stream($validated) as $customer) {
                    if (!$first) {
                        echo ',';
                    }

                    $resource = new CustomerOrderResource($customer);

                    echo json_encode(
                        $resource->toArray($request),
                        JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                        | JSON_THROW_ON_ERROR
                    );

                    $first = false;
                }

                echo ']';
            },
            200,
            [
                'Content-Type' => 'application/json',
            ]
        );
    }
}