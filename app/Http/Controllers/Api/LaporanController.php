<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReportFilterRequest;
use App\Services\SalesReport;
use Illuminate\Http\JsonResponse;

class LaporanController extends Controller
{
    public function index(ReportFilterRequest $request, SalesReport $report): JsonResponse
    {
        $data = $report->data($request->validated());
        return response()->json(['data' => [
            'jumlah_pesanan' => $data['totalPesanan'],
            'total_pendapatan' => $data['pendapatan'],
            'per_status' => $data['perStatus'],
        ]]);
    }
}
