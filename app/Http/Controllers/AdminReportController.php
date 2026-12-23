<?php

namespace App\Http\Controllers;

use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Services\BlatikSaeApi;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class AdminReportController extends Controller
{
    protected $api;

    public function __construct()
    {
        $this->api = new BlatikSaeApi();
    }

    // Halaman laporan di layar (juga dipakai untuk cetak lewat browser)
    public function index(Request $request)
    {
        return view('components.admin-report', $this->buildReport($request));
    }

    // Unduh laporan sebagai PDF
    public function pdf(Request $request)
    {
        $data = $this->buildReport($request);

        return Pdf::loadView('components.admin-report-pdf', $data)
            ->setPaper('a4', 'portrait')
            ->download($this->fileName($data, 'pdf'));
    }

    // Unduh laporan sebagai Excel (.xlsx): 4 sheet (Ringkasan, Rincian Pesanan, Rekap Produk, Stok Produk)
    public function excel(Request $request)
    {
        $data = $this->buildReport($request);
        $report = $data['report'];
        $orders = $report['orders'] ?? [];
        $products = $report['products'] ?? [];
        $stock = $report['stock'] ?? [];
        $summary = $report['summary'] ?? ['totalOrders' => 0, 'totalItems' => 0, 'totalRevenue' => 0];

        $rupiahFormat = '"Rp" #,##0';
        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '4B3B2A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ];
        $borderStyle = ['borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]]];
        $printedAt = now()->timezone('Asia/Jakarta')->format('d/m/Y H:i') . ' WIB';

        $spreadsheet = new Spreadsheet();

        // ---------- Sheet 1: Ringkasan ----------
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Ringkasan');
        $sheet->setCellValue('A1', 'LAPORAN PENJUALAN BLATIK SAE');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->setCellValue('A2', 'Periode');
        $sheet->setCellValue('B2', $data['periodLabel']);
        $sheet->setCellValue('A3', 'Dicetak');
        $sheet->setCellValue('B3', $printedAt);
        $sheet->setCellValue('A5', 'Jumlah Pesanan');
        $sheet->setCellValue('B5', (int) $summary['totalOrders']);
        $sheet->setCellValue('A6', 'Produk Terjual');
        $sheet->setCellValue('B6', (int) $summary['totalItems']);
        $sheet->setCellValue('A7', 'Total Pendapatan');
        $sheet->setCellValue('B7', (float) $summary['totalRevenue']);
        $sheet->getStyle('B7')->getNumberFormat()->setFormatCode($rupiahFormat);
        $sheet->getStyle('A5:A7')->getFont()->setBold(true);
        $sheet->getStyle('B2:B7')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $sheet->setCellValue('A9', 'Catatan: hanya pesanan dengan status pembayaran berhasil (paid) yang dihitung.');
        $sheet->getStyle('A9')->getFont()->setItalic(true);
        $sheet->getColumnDimension('A')->setWidth(22);
        $sheet->getColumnDimension('B')->setWidth(32);

        // ---------- Sheet 2: Rincian Pesanan ----------
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('Rincian Pesanan');
        $sheet->fromArray(['No', 'Tanggal', 'Kode Pesanan', 'Pelanggan', 'Metode Bayar', 'Total'], null, 'A1');
        $sheet->getStyle('A1:F1')->applyFromArray($headerStyle);

        $row = 2;
        foreach ($orders as $i => $o) {
            $sheet->setCellValue("A{$row}", $i + 1);
            $sheet->setCellValue("B{$row}", Carbon::parse($o['created_at'])->timezone('Asia/Jakarta')->format('d/m/Y H:i'));
            $sheet->setCellValue("C{$row}", $o['order_code']);
            $sheet->setCellValue("D{$row}", $o['user_name']);
            $sheet->setCellValue("E{$row}", $o['payment_method'] ?: '-');
            $sheet->setCellValue("F{$row}", (float) $o['total_amount']);
            $row++;
        }
        $lastDataRow = $row - 1;
        if ($lastDataRow >= 2) {
            $sheet->setCellValue("E{$row}", 'Total Pendapatan');
            $sheet->setCellValue("F{$row}", "=SUM(F2:F{$lastDataRow})");
            $sheet->getStyle("E{$row}:F{$row}")->getFont()->setBold(true);
            $sheet->getStyle("E{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("A1:F{$row}")->applyFromArray($borderStyle);
        } else {
            $sheet->setCellValue('A2', 'Tidak ada penjualan pada periode ini.');
            $sheet->getStyle('A1:F1')->applyFromArray($borderStyle);
        }
        $sheet->getStyle("F2:F{$row}")->getNumberFormat()->setFormatCode($rupiahFormat);
        foreach (['A' => 6, 'B' => 18, 'C' => 26, 'D' => 28, 'E' => 18, 'F' => 20] as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }
        $sheet->freezePane('A2');

        // ---------- Sheet 3: Rekap Produk ----------
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('Rekap Produk');
        $sheet->fromArray(['No', 'Nama Produk', 'Jumlah Terjual', 'Pendapatan'], null, 'A1');
        $sheet->getStyle('A1:D1')->applyFromArray($headerStyle);

        $row = 2;
        foreach ($products as $i => $p) {
            $sheet->setCellValue("A{$row}", $i + 1);
            $sheet->setCellValue("B{$row}", $p['name']);
            $sheet->setCellValue("C{$row}", (int) $p['total_qty']);
            $sheet->setCellValue("D{$row}", (float) $p['total_revenue']);
            $row++;
        }
        $lastDataRow = $row - 1;
        if ($lastDataRow >= 2) {
            $sheet->setCellValue("B{$row}", 'Total');
            $sheet->setCellValue("C{$row}", "=SUM(C2:C{$lastDataRow})");
            $sheet->setCellValue("D{$row}", "=SUM(D2:D{$lastDataRow})");
            $sheet->getStyle("B{$row}:D{$row}")->getFont()->setBold(true);
            $sheet->getStyle("B{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("A1:D{$row}")->applyFromArray($borderStyle);
        } else {
            $sheet->setCellValue('A2', 'Tidak ada produk terjual pada periode ini.');
            $sheet->getStyle('A1:D1')->applyFromArray($borderStyle);
        }
        $sheet->getStyle("D2:D{$row}")->getNumberFormat()->setFormatCode($rupiahFormat);
        foreach (['A' => 6, 'B' => 36, 'C' => 16, 'D' => 20] as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }
        $sheet->freezePane('A2');

        // ---------- Sheet 4: Stok Produk ----------
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('Stok Produk');
        $sheet->setCellValue('A1', 'Posisi stok saat laporan dibuat (' . $printedAt . '). Tersedia = Stok Fisik - Ditahan pesanan yang belum dibayar.');
        $sheet->getStyle('A1')->getFont()->setItalic(true);
        $sheet->fromArray(['No', 'Nama Produk', 'Kategori', 'Stok Fisik', 'Ditahan', 'Tersedia'], null, 'A3');
        $sheet->getStyle('A3:F3')->applyFromArray($headerStyle);

        $row = 4;
        foreach ($stock as $i => $st) {
            $sheet->setCellValue("A{$row}", $i + 1);
            $sheet->setCellValue("B{$row}", $st['name']);
            $sheet->setCellValue("C{$row}", $st['category_name'] ?: '-');
            $sheet->setCellValue("D{$row}", (int) $st['stock']);
            $sheet->setCellValue("E{$row}", (int) $st['reserved']);
            $sheet->setCellValue("F{$row}", (int) $st['available']);
            $row++;
        }
        $lastDataRow = $row - 1;
        if ($lastDataRow >= 4) {
            $sheet->setCellValue("C{$row}", 'Total');
            foreach (['D', 'E', 'F'] as $col) {
                $sheet->setCellValue("{$col}{$row}", "=SUM({$col}4:{$col}{$lastDataRow})");
            }
            $sheet->getStyle("C{$row}:F{$row}")->getFont()->setBold(true);
            $sheet->getStyle("C{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("A3:F{$row}")->applyFromArray($borderStyle);
        } else {
            $sheet->setCellValue('A4', 'Belum ada data produk.');
        }
        foreach (['A' => 6, 'B' => 36, 'C' => 22, 'D' => 14, 'E' => 12, 'F' => 12] as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }
        $sheet->freezePane('A4');

        $spreadsheet->setActiveSheetIndex(0);

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
        }, $this->fileName($data, 'xlsx'), [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function fileName(array $data, string $ext): string
    {
        return "laporan-penjualan_{$data['startDate']}_sd_{$data['endDate']}.{$ext}";
    }

    // Menentukan rentang tanggal dari pilihan filter, lalu mengambil data laporan dari API
    private function buildReport(Request $request): array
    {
        Carbon::setLocale('id');

        // mode: month (per bulan) | year (per tahun) | range (sesuai tanggal)
        $mode = $request->get('mode', 'month');
        if (!in_array($mode, ['month', 'year', 'range'])) {
            $mode = 'month';
        }

        $month = (int) $request->get('month', date('n'));
        $year  = (int) $request->get('year', date('Y'));
        $month = max(1, min(12, $month));
        $year  = max(2000, min(2100, $year));

        if ($mode === 'year') {
            $start = Carbon::create($year, 1, 1)->startOfDay();
            $end   = Carbon::create($year, 12, 31)->startOfDay();
            $periodLabel = "Tahun {$year}";
        } elseif ($mode === 'range') {
            try {
                $start = Carbon::parse($request->get('start', date('Y-m-01')))->startOfDay();
                $end   = Carbon::parse($request->get('end', date('Y-m-d')))->startOfDay();
            } catch (\Exception $e) {
                $start = Carbon::now()->startOfMonth()->startOfDay();
                $end   = Carbon::now()->startOfDay();
            }
            if ($start->gt($end)) {
                [$start, $end] = [$end, $start];
            }
            $periodLabel = $start->translatedFormat('d F Y') . ' s/d ' . $end->translatedFormat('d F Y');
        } else {
            $start = Carbon::create($year, $month, 1)->startOfDay();
            $end   = $start->copy()->endOfMonth()->startOfDay();
            $periodLabel = $start->translatedFormat('F Y');
        }

        $report = [
            'summary'  => ['totalOrders' => 0, 'totalItems' => 0, 'totalRevenue' => 0],
            'orders'   => [],
            'products' => [],
        ];
        $error = null;

        try {
            $response = $this->api->getSalesReport($start->format('Y-m-d'), $end->format('Y-m-d'));
            if (isset($response['data'])) {
                $report = $response['data'];
            } else {
                $error = $response['message'] ?? 'Gagal memuat laporan penjualan.';
            }
        } catch (\Exception $e) {
            $error = 'Gagal memuat laporan penjualan: ' . $e->getMessage();
        }

        return [
            'report'      => $report,
            'error'       => $error,
            'mode'        => $mode,
            'month'       => $month,
            'year'        => $year,
            'startDate'   => $start->format('Y-m-d'),
            'endDate'     => $end->format('Y-m-d'),
            'periodLabel' => $periodLabel,
        ];
    }
}