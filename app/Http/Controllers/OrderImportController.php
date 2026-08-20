<?php

namespace App\Http\Controllers;

use App\Services\OrderImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class OrderImportController extends Controller
{
    public function __construct(
        private readonly OrderImportService $importService
    ) {
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'file' => [
                'required',
                'file',
            ],
        ]);

        try {
            $file = $request->file('file');

            $result = $this->importService->import(
                $file->getRealPath(),
                $file->getClientOriginalName()
            );

            return response()->json([
                'message' => 'File processed successfully.',
                'data' => $result,
            ]);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'message' => 'Unable to process file.',
            ], 500);
        }
    }
}