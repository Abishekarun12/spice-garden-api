<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Profit &amp; Loss Report</title>
    <style>
        body { font-family: sans-serif; font-size: 12px; color: #222; }
        h1 { font-size: 18px; margin-bottom: 0; }
        p.period { color: #666; margin-top: 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        th, td { border: 1px solid #ccc; padding: 6px 8px; text-align: right; }
        th, td:first-child { text-align: left; }
        thead th { background: #f2f2f2; }
        tfoot td { font-weight: bold; background: #fafafa; }
    </style>
</head>
<body>
    <h1>Spice Garden — Profit &amp; Loss Report</h1>
    <p class="period">Period: {{ $period }}</p>

    <table>
        <thead>
            <tr>
                <th>Franchise</th>
                <th>Revenue</th>
                <th>Expenses</th>
                <th>Salaries</th>
                <th>Total Costs</th>
                <th>Gross Profit</th>
                <th>Margin %</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($franchises as $row)
                <tr>
                    <td>{{ $row['franchise'] }}</td>
                    <td>{{ number_format($row['revenue'], 2) }}</td>
                    <td>{{ number_format($row['expenses'], 2) }}</td>
                    <td>{{ number_format($row['salaries'], 2) }}</td>
                    <td>{{ number_format($row['total_costs'], 2) }}</td>
                    <td>{{ number_format($row['gross_profit'], 2) }}</td>
                    <td>{{ $row['margin_pct'] }}%</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td>Total</td>
                <td>{{ number_format(collect($franchises)->sum('revenue'), 2) }}</td>
                <td>{{ number_format(collect($franchises)->sum('expenses'), 2) }}</td>
                <td>{{ number_format(collect($franchises)->sum('salaries'), 2) }}</td>
                <td>{{ number_format(collect($franchises)->sum('total_costs'), 2) }}</td>
                <td>{{ number_format(collect($franchises)->sum('gross_profit'), 2) }}</td>
                <td>&mdash;</td>
            </tr>
        </tfoot>
    </table>
</body>
</html>
