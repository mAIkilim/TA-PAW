<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReportFilterRequest;
use App\Services\SalesReport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\View\View;

class LaporanController extends Controller
{
    public function index(ReportFilterRequest $request, SalesReport $report): View
    {
        return view('laporan', $report->data($request->validated()));
    }

    public function pdf(ReportFilterRequest $request, SalesReport $report)
    {
        return Pdf::loadView('laporan-pdf', $report->data($request->validated()))
            ->setPaper('a4', 'portrait')->download('laporan-pesanan.pdf');
    }
}
