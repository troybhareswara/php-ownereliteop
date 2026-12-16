<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Property;
use Carbon\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SalesReportService
{
    public function generate(int $year, ?string $propertyId = null): array
    {
        $start = Carbon::create($year, 1, 1)->startOfDay();
        $end = Carbon::create($year, 12, 31)->endOfDay();

        $bookingsQuery = Booking::query()
            ->whereBetween('check_in', [$start, $end])
            ->with('property:id,name')
            ->orderBy('check_in');

        if ($propertyId !== null && $propertyId !== '' && $propertyId !== 'all') {
            $bookingsQuery->where('property_id', $propertyId);
        }

        $bookings = $bookingsQuery->get();

        $totalBookings = $bookings->count();
        $completedBookings = $bookings->where('status', Booking::STATUS_COMPLETED);
        $completedCount = $completedBookings->count();
        $totalRevenue = (float) $completedBookings->sum(fn (Booking $b) => (float) $b->price);

        // Fix division by zero (avoid NaN/INF when totalBookings > 0 but completedCount === 0)
        $avgBookingValue = $completedCount > 0 ? $totalRevenue / $completedCount : 0.0;
        $completionRate = $totalBookings > 0 ? ($completedCount / $totalBookings) * 100 : 0.0;

        $propertiesQuery = Property::query()
            ->with(['bookings' => function ($q) use ($start, $end) {
                $q->whereBetween('check_in', [$start, $end])
                    ->select('id', 'property_id', 'price', 'status');
            }]);

        if ($propertyId !== null && $propertyId !== '' && $propertyId !== 'all') {
            $propertiesQuery->where('id', $propertyId);
        }

        $byProperty = $propertiesQuery->get()
            ->map(function (Property $property) use ($totalRevenue) {
                $propBookings = $property->bookings;
                $propRevenue = (float) $propBookings
                    ->where('status', Booking::STATUS_COMPLETED)
                    ->sum(fn ($b) => (float) $b->price);
                $propCount = $propBookings->count();

                return [
                    'id' => $property->id,
                    'name' => $property->name,
                    'bookings' => $propCount,
                    'revenue' => $propRevenue,
                    'percentage' => $totalRevenue > 0 ? ($propRevenue / $totalRevenue) * 100 : 0.0,
                ];
            })
            ->filter(fn (array $row) => $row['bookings'] > 0)
            ->sortByDesc('revenue')
            ->values()
            ->all();

        $byMonth = [];
        for ($month = 1; $month <= 12; $month++) {
            $monthBookings = $bookings->filter(fn (Booking $b) => (int) $b->check_in->format('n') === $month);
            $monthCompleted = $monthBookings->where('status', Booking::STATUS_COMPLETED);

            $byMonth[] = [
                'month' => $month,
                'monthName' => Carbon::create($year, $month, 1)->format('M'),
                'bookings' => $monthBookings->count(),
                'revenue' => (float) $monthCompleted->sum(fn (Booking $b) => (float) $b->price),
            ];
        }

        $statusBreakdown = [
            'completed' => $completedCount,
            'pending' => $bookings->where('status', Booking::STATUS_PENDING)->count(),
            'cancelled' => $bookings->where('status', Booking::STATUS_CANCELLED)->count(),
        ];

        return [
            'summary' => [
                'totalBookings' => $totalBookings,
                'totalRevenue' => $totalRevenue,
                'avgBookingValue' => $avgBookingValue,
                'completionRate' => $completionRate,
                'year' => $year,
            ],
            'byProperty' => $byProperty,
            'byMonth' => $byMonth,
            'statusBreakdown' => $statusBreakdown,
        ];
    }

    public function toCsvStream(array $reportData, string $propertyName): StreamedResponse
    {
        $year = $reportData['summary']['year'];
        $filename = "sales-report-{$year}.csv";

        return response()->streamDownload(function () use ($reportData, $propertyName, $year): void {
            $handle = fopen('php://output', 'w');

            $this->writeCsvRow($handle, ["Sales Report - {$year}"]);
            $this->writeCsvRow($handle, ['Property', $propertyName]);
            $this->writeCsvRow($handle, ['Generated', now()->setTimezone(config('app.display_timezone', 'Asia/Makassar'))->format('Y-m-d H:i')]);
            $this->writeCsvRow($handle, []);

            $this->writeCsvRow($handle, ['SUMMARY']);
            $this->writeCsvRow($handle, ['Total Bookings', $reportData['summary']['totalBookings']]);
            $this->writeCsvRow($handle, ['Total Revenue', $reportData['summary']['totalRevenue']]);
            $this->writeCsvRow($handle, ['Average Booking Value', round($reportData['summary']['avgBookingValue'], 2)]);
            $this->writeCsvRow($handle, ['Completion Rate', number_format($reportData['summary']['completionRate'], 1).'%']);
            $this->writeCsvRow($handle, []);

            $this->writeCsvRow($handle, ['BY MONTH']);
            $this->writeCsvRow($handle, ['Month', 'Bookings', 'Revenue']);
            foreach ($reportData['byMonth'] as $m) {
                $this->writeCsvRow($handle, [$m['monthName'], $m['bookings'], $m['revenue']]);
            }
            $this->writeCsvRow($handle, []);

            $this->writeCsvRow($handle, ['BY PROPERTY']);
            $this->writeCsvRow($handle, ['Property', 'Bookings', 'Revenue', 'Share %']);
            foreach ($reportData['byProperty'] as $p) {
                $this->writeCsvRow($handle, [$p['name'], $p['bookings'], $p['revenue'], number_format($p['percentage'], 1).'%']);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function writeCsvRow($handle, array $row): void
    {
        fputcsv($handle, array_map(fn ($cell) => $this->sanitizeCsvCell($cell), $row));
    }

    private function sanitizeCsvCell(mixed $value): mixed
    {
        if (! is_string($value) || $value === '') {
            return $value;
        }

        if (preg_match('/^[\t\r\n ]*[=+\-@]/', $value) === 1 || in_array($value[0], ["\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
