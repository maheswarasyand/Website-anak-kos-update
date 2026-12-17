<?php

namespace App\Http\Controllers;

use App\Services\FinanceReport;
use App\Support\Report\ReportPdf;
use App\Support\Report\ReportXlsx;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ReportController extends Controller
{
    public function download(Request $request, string $format, FinanceReport $reports): Response
    {
        $month = min(12, max(1, (int) $request->query('bulan', now()->month)));
        $year = min(2100, max(2000, (int) $request->query('tahun', now()->year)));

        $data = $reports->build($request->user(), $month, $year);
        $name = sprintf('laporan-keuangan-%d-%02d', $year, $month);

        if ($format === 'pdf') {
            $body = (new ReportPdf)->render($data);
            $type = 'application/pdf';
        } else {
            $body = (new ReportXlsx)->render($data);
            $type = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
        }

        return response($body, 200, [
            'Content-Type' => $type,
            'Content-Disposition' => 'attachment; filename="'.$name.'.'.$format.'"',
            'Cache-Control' => 'no-store, private',
            'Content-Length' => (string) strlen($body),
        ]);
    }
}
