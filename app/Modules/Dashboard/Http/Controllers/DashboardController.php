<?php

namespace App\Modules\Dashboard\Http\Controllers;

use App\Contracts\InventoryServiceInterface;
use App\Contracts\ReportServiceInterface;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(ReportServiceInterface $reports, InventoryServiceInterface $inventory)
    {
        $summary = $reports->salesSummary();
        $lowStock = $inventory->lowStock(); // empty until Inventory team implements it

        return view('dashboard::index', compact('summary', 'lowStock'));
    }

    public function report(Request $request, ReportServiceInterface $reports): View
    {
        $filters = $this->validatedReportFilters($request);
        $summary = $reports->salesSummary($filters['from'] ?? null, $filters['to'] ?? null);
        $exportUrl = route('admin.reports.sales.export', array_filter($filters));

        return view('dashboard::reports.sales', compact('filters', 'summary', 'exportUrl'));
    }

    public function export(Request $request, ReportServiceInterface $reports): Response
    {
        $filters = $this->validatedReportFilters($request);
        $summary = $reports->salesSummary($filters['from'] ?? null, $filters['to'] ?? null);
        $stream = fopen('php://temp', 'r+');

        if ($stream === false) {
            throw new \RuntimeException('Unable to create the sales report CSV.');
        }

        $rows = [
            ['From', 'To', 'Total sales', 'Order count'],
            [
                $filters['from'] ?? '',
                $filters['to'] ?? '',
                number_format($summary['total_sales'], 2, '.', ''),
                $summary['order_count'],
            ],
        ];

        foreach ($rows as $row) {
            if (fputcsv($stream, $row, ',', '"', '') === false) {
                fclose($stream);
                throw new \RuntimeException('Unable to write the sales report CSV.');
            }
        }

        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);

        if ($csv === false) {
            throw new \RuntimeException('Unable to read the sales report CSV.');
        }

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="sales-report.csv"',
        ]);
    }

    private function validatedReportFilters(Request $request): array
    {
        $rules = [
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ];

        if ($request->filled('from')) {
            $rules['to'][] = 'after_or_equal:from';
        }

        return $request->validate($rules);
    }
}
