<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class ProfitLossExport implements FromCollection, WithHeadings, WithMapping
{
    public function __construct(protected Collection $rows)
    {
    }

    public function collection(): Collection
    {
        return $this->rows;
    }

    public function headings(): array
    {
        return [
            'Franchise',
            'Revenue',
            'Expenses',
            'Salaries',
            'Total Costs',
            'Gross Profit',
            'Margin %',
        ];
    }

    public function map($row): array
    {
        return [
            $row['franchise'],
            $row['revenue'],
            $row['expenses'],
            $row['salaries'],
            $row['total_costs'],
            $row['gross_profit'],
            $row['margin_pct'],
        ];
    }
}
