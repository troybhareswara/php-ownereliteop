<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\Setting;
use App\Services\SalesReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SalesReportController extends Controller
{
    public function __construct(private readonly SalesReportService $salesReportService)
    {
    }

    public function index(Request $request): View
    {
        $currentYear = (int) now()->format('Y');
        $selectedYear = (int) $request->query('year', $currentYear);
        $selectedProperty = (string) $request->query('propertyId', 'all');

        $availableYears = collect(range(0, 5))->map(fn (int $i) => $currentYear - $i)->all();
        $properties = Property::query()->orderBy('name')->get(['id', 'name']);

        $propertyFilter = $selectedProperty !== 'all' ? $selectedProperty : null;
        $reportData = $this->salesReportService->generate($selectedYear, $propertyFilter);
        $previousYearReport = $this->salesReportService->generate($selectedYear - 1, $propertyFilter);

        $currRev = (float) $reportData['summary']['totalRevenue'];
        $prevRev = (float) $previousYearReport['summary']['totalRevenue'];
        $yoyChangePercent = $prevRev > 0 ? (($currRev - $prevRev) / $prevRev) * 100 : null;
        $usdRate = Setting::usdRate();

        $propertyName = $selectedProperty === 'all'
            ? 'All Properties'
            : ($properties->firstWhere('id', $selectedProperty)?->name ?? 'All Properties');

        return view('admin.reports.sales', compact(
            'reportData',
            'properties',
            'availableYears',
            'selectedYear',
            'selectedProperty',
            'propertyName',
            'usdRate',
            'yoyChangePercent'
        ));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $selectedYear = (int) $request->query('year', now()->format('Y'));
        $selectedProperty = (string) $request->query('propertyId', 'all');

        $reportData = $this->salesReportService->generate(
            $selectedYear,
            $selectedProperty !== 'all' ? $selectedProperty : null
        );

        $propertyName = $selectedProperty === 'all'
            ? 'All Properties'
            : (Property::query()->find($selectedProperty)?->name ?? 'Unknown');

        return $this->salesReportService->toCsvStream($reportData, $propertyName);
    }

    public function print(Request $request): View
    {
        $selectedYear = (int) $request->query('year', now()->format('Y'));
        $selectedProperty = (string) $request->query('propertyId', 'all');

        $reportData = $this->salesReportService->generate(
            $selectedYear,
            $selectedProperty !== 'all' ? $selectedProperty : null
        );

        $propertyName = $selectedProperty === 'all'
            ? 'All Properties'
            : (Property::query()->find($selectedProperty)?->name ?? 'Unknown');

        return view('admin.reports.sales-print', compact(
            'reportData',
            'selectedYear',
            'propertyName'
        ));
    }
}
