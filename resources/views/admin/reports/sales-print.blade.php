@php
    use App\Support\Format;

    $monthRevenues = array_column($reportData['byMonth'], 'revenue');
    $maxMonthRevenue = max(1, count($monthRevenues) > 0 ? max($monthRevenues) : 1);
    $today = now()->setTimezone(Format::timezone())->format('F j, Y');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Sales Report {{ $selectedYear }}</title>
    <style>
        @page { size: A4; margin: 15mm; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Helvetica Neue', Arial, sans-serif;
            font-size: 10pt;
            line-height: 1.5;
            color: #1a1a1a;
            padding: 20px;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            padding-bottom: 16px;
            margin-bottom: 20px;
            border-bottom: 2px solid #8B4513;
        }
        .header-left { display: flex; align-items: center; gap: 12px; }
        .header-left img { width: 36px; height: 36px; object-fit: contain; }
        .header-left h1 { font-size: 18pt; font-weight: 700; color: #8B4513; }
        .header-left p { font-size: 8pt; color: #666; }
        .header-right { text-align: right; }
        .header-right .label { font-size: 8pt; color: #888; }
        .header-right .value { font-size: 11pt; font-weight: 600; color: #1a1a1a; margin-top: 2px; }
        .summary {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
            margin-bottom: 20px;
        }
        .summary-card {
            border: 1px solid #e5e5e5;
            border-radius: 6px;
            padding: 12px;
        }
        .summary-card .label {
            font-size: 7pt;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #888;
            margin-bottom: 4px;
        }
        .summary-card .value { font-size: 14pt; font-weight: 700; color: #1a1a1a; }
        .summary-card.revenue .value { color: #8B4513; }
        .section { margin-bottom: 16px; }
        .section-title {
            font-size: 10pt;
            font-weight: 600;
            color: #1a1a1a;
            padding-bottom: 8px;
            margin-bottom: 10px;
            border-bottom: 1px solid #e5e5e5;
        }
        .bar-chart { display: flex; flex-direction: column; gap: 8px; }
        .bar-row { display: flex; align-items: center; min-height: 22px; }
        .bar-label { width: 40px; font-size: 9pt; color: #444; flex-shrink: 0; }
        .bar-track { flex: 1; height: 16px; background: #f0f0f0; border-radius: 3px; overflow: hidden; margin: 0 12px; }
        .bar-fill { height: 100%; background: #8B4513; border-radius: 3px; }
        .bar-value { width: 115px; font-size: 9pt; color: #444; text-align: right; font-family: 'Courier New', monospace; flex-shrink: 0; }
        .table { width: 100%; border-collapse: collapse; font-size: 9pt; }
        .table th {
            background: #f8f8f8;
            padding: 10px 12px;
            text-align: left;
            font-size: 7pt;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #555;
            border-bottom: 1px solid #e5e5e5;
        }
        .table td { padding: 10px 12px; border-bottom: 1px solid #f0f0f0; }
        .table tr:nth-child(even) td { background: #fafafa; }
        .table .right { text-align: right; }
        .table .mono { font-family: 'Courier New', monospace; font-size: 9pt; }
        .table .accent { color: #8B4513; font-weight: 600; }
        .status { display: flex; gap: 20px; padding: 10px 14px; background: #f8f8f8; border-radius: 6px; }
        .status-item { display: flex; align-items: center; gap: 6px; font-size: 9pt; }
        .status-dot { width: 8px; height: 8px; border-radius: 50%; }
        .status-dot.completed { background: #8B4513; }
        .status-dot.pending { background: #d97706; }
        .status-dot.cancelled { background: #ef4444; }
        .footer {
            display: flex;
            justify-content: space-between;
            padding-top: 12px;
            margin-top: 20px;
            border-top: 1px solid #eee;
            font-size: 8pt;
            color: #999;
        }
        button { display: none; }
        @media screen {
            button {
                display: block;
                position: fixed;
                bottom: 30px;
                right: 30px;
                padding: 12px 24px;
                background: #8B4513;
                color: white;
                border: none;
                border-radius: 6px;
                font-size: 11pt;
                font-weight: 600;
                cursor: pointer;
                box-shadow: 0 2px 8px rgba(139, 69, 19, 0.3);
            }
            button:hover { background: #A0522D; }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-left">
            <img src="{{ asset('images/logo.webp') }}" alt="Logo" onerror="this.style.display='none'">
            <div>
                <h1>Sales Report</h1>
                <p>Elite Operates</p>
            </div>
        </div>
        <div class="header-right">
            <div class="label">Period</div>
            <div class="value">{{ $selectedYear }}</div>
            <div class="label" style="margin-top: 8px">Property</div>
            <div class="value">{{ $propertyName }}</div>
        </div>
    </div>

    <div class="summary">
        <div class="summary-card revenue">
            <div class="label">Total Revenue</div>
            <div class="value">{{ Format::currency($reportData['summary']['totalRevenue']) }}</div>
        </div>
        <div class="summary-card">
            <div class="label">Total Bookings</div>
            <div class="value">{{ $reportData['summary']['totalBookings'] }}</div>
        </div>
        <div class="summary-card">
            <div class="label">Avg. Value</div>
            <div class="value">{{ Format::currency($reportData['summary']['avgBookingValue']) }}</div>
        </div>
        <div class="summary-card">
            <div class="label">Completion Rate</div>
            <div class="value">{{ number_format($reportData['summary']['completionRate'], 1) }}%</div>
        </div>
    </div>

    <div class="section">
        <div class="section-title">Revenue by Month</div>
        <div class="bar-chart">
            @foreach ($reportData['byMonth'] as $m)
                @php
                    $pct = ($m['revenue'] / $maxMonthRevenue) * 100;
                @endphp
                <div class="bar-row">
                    <div class="bar-label">{{ $m['monthName'] }}</div>
                    <div class="bar-track">
                        <div class="bar-fill" style="width: {{ number_format($pct, 0, '.', '') }}%"></div>
                    </div>
                    <div class="bar-value">{{ Format::currency($m['revenue']) }}</div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="section">
        <div class="section-title">Revenue by Property</div>
        <table class="table">
            <thead>
                <tr>
                    <th>Property</th>
                    <th class="right">Bookings</th>
                    <th class="right">Revenue</th>
                    <th class="right">Share</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($reportData['byProperty'] as $p)
                    <tr>
                        <td>{{ $p['name'] }}</td>
                        <td class="right">{{ $p['bookings'] }}</td>
                        <td class="right mono accent">{{ Format::currency($p['revenue']) }}</td>
                        <td class="right">{{ number_format($p['percentage'], 1) }}%</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="section">
        <div class="section-title">Booking Status</div>
        <div class="status">
            <div class="status-item">
                <div class="status-dot completed"></div>
                <span>Completed: {{ $reportData['statusBreakdown']['completed'] }}</span>
            </div>
            <div class="status-item">
                <div class="status-dot pending"></div>
                <span>Pending: {{ $reportData['statusBreakdown']['pending'] }}</span>
            </div>
            <div class="status-item">
                <div class="status-dot cancelled"></div>
                <span>Cancelled: {{ $reportData['statusBreakdown']['cancelled'] }}</span>
            </div>
        </div>
    </div>

    <div class="footer">
        <span>Generated: {{ $today }}</span>
        <span>Elite Operates - Confidential</span>
    </div>

    <button onclick="window.print()">Print / Save as PDF</button>
    <script>
        window.onload = () => setTimeout(() => window.print(), 300);
    </script>
</body>
</html>
