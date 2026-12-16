<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\SalesReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SalesReportApiController extends Controller
{
    public function __construct(private readonly SalesReportService $salesReportService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'year' => ['nullable', 'integer', 'between:2000,2100'],
            'propertyId' => ['nullable', 'string', 'max:64'],
        ]);

        $year = (int) ($validated['year'] ?? now()->format('Y'));
        $propertyId = $validated['propertyId'] ?? null;

        return response()->json([
            'data' => $this->salesReportService->generate($year, $propertyId),
        ]);
    }
}
