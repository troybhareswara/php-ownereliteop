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
        $year = (int) $request->query('year', now()->format('Y'));
        $propertyId = $request->query('propertyId');

        return response()->json([
            'data' => $this->salesReportService->generate($year, $propertyId),
        ]);
    }
}
