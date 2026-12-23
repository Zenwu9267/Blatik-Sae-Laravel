@push('styles')
<style>
    .report-header { display: none; }

    @media print {
        nav, footer, .navbar, .offcanvas, .no-print { display: none !important; }
        body { background: #fff !important; }
        main.container { max-width: 100% !important; padding: 0 !important; }
        .report-header { display: block; text-align: center; margin-bottom: 1rem; border-bottom: 2px solid #000; padding-bottom: .5rem; }
        .card { border: none !important; box-shadow: none !important; }
        table { font-size: 11px; }
        tr { page-break-inside: avoid; }
        thead { display: table-header-group; }
        h6 { page-break-after: avoid; }
        .table-responsive { overflow: visible !important; }
        @page { size: A4; margin: 15mm; }
    }
</style>
@endpush

@php
    $rupiah = fn($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
    $bulan = [1=>'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    $summary = $report['summary'] ?? ['totalOrders' => 0, 'totalItems' => 0, 'totalRevenue' => 0];
    $orders = $report['orders'] ?? [];
    $products = $report['products'] ?? [];
    $stock = $report['stock'] ?? [];
    $stockTotals = [
        'stock' => array_sum(array_column($stock, 'stock')),
        'reserved' => array_sum(array_column($stock, 'reserved')),
        'available' => array_sum(array_column($stock, 'available')),
    ];
@endphp

@push('scripts')
    <script>
// Tampilkan hanya kolom filter yang sesuai dengan jenis periode
(function () {
    const select = document.getElementById('modeSelect');
    function toggle() {
        document.querySelectorAll('.mode-field').forEach(el => {
            el.classList.toggle('d-none', !el.dataset.mode.split(' ').includes(select.value));
        });
    }
    select.addEventListener('change', toggle);
    toggle();
})();
    </script>
@endpush

<x-admin-layout>
    <div class="container py-4">

        {{-- Judul layar --}}
        <div class="d-flex justify-content-between align-items-center mb-3 no-print">
            <h3 class="section-title mb-0"><i class="bi bi-printer"></i> Laporan Penjualan</h3>
            @php
                $exportParams = ['mode' => $mode, 'month' => $month, 'year' => $year, 'start' => $startDate, 'end' => $endDate];
            @endphp
            <div class="d-flex gap-2">
                <a href="{{ route('admin.report.pdf', $exportParams) }}" class="btn btn-danger">
                    <i class="bi bi-file-earmark-pdf me-1"></i> Unduh PDF
                </a>
                <a href="{{ route('admin.report.excel', $exportParams) }}" class="btn btn-success">
                    <i class="bi bi-file-earmark-excel me-1"></i> Unduh Excel
                </a>
                <button type="button" class="btn btn-dark" onclick="window.print()">
                    <i class="bi bi-printer me-1"></i> Cetak
                </button>
            </div>
        </div>

        {{-- Filter periode --}}
        <form method="GET" action="{{ route('admin.report') }}" class="card card-body mb-4 no-print">
            <div class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Jenis Periode</label>
                    <select name="mode" id="modeSelect" class="form-select">
                        <option value="month" {{ $mode === 'month' ? 'selected' : '' }}>Per Bulan</option>
                        <option value="year" {{ $mode === 'year' ? 'selected' : '' }}>Per Tahun</option>
                        <option value="range" {{ $mode === 'range' ? 'selected' : '' }}>Sesuai Tanggal</option>
                    </select>
                </div>

                <div class="col-md-3 mode-field" data-mode="month">
                    <label class="form-label fw-semibold">Bulan</label>
                    <select name="month" class="form-select">
                        @for ($i = 1; $i <= 12; $i++)
                            <option value="{{ $i }}" {{ $month == $i ? 'selected' : '' }}>{{ $bulan[$i] }}</option>
                        @endfor
                    </select>
                </div>

                <div class="col-md-2 mode-field" data-mode="month year">
                    <label class="form-label fw-semibold">Tahun</label>
                    <input type="number" name="year" class="form-control" value="{{ $year }}" min="2000" max="2100">
                </div>

                <div class="col-md-3 mode-field" data-mode="range">
                    <label class="form-label fw-semibold">Dari Tanggal</label>
                    <input type="date" name="start" class="form-control" value="{{ $startDate }}">
                </div>
                <div class="col-md-3 mode-field" data-mode="range">
                    <label class="form-label fw-semibold">Sampai Tanggal</label>
                    <input type="date" name="end" class="form-control" value="{{ $endDate }}">
                </div>

                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-funnel me-1"></i> Tampilkan</button>
                </div>
            </div>
        </form>

        @if ($error)
            <div class="alert alert-danger no-print">{{ $error }}</div>
        @endif

        {{-- Kop laporan (tampil saat dicetak) --}}
        <div class="report-header">
            <h4 class="mb-0 fw-bold">BLATIK SAE</h4>
            <div class="fw-semibold">LAPORAN PENJUALAN</div>
            <div>Periode: {{ $periodLabel }}</div>
        </div>

        <div class="mb-3">
            <h5 class="mb-0">Periode: {{ $periodLabel }}</h5>
            <small class="text-muted">Hanya pesanan dengan status pembayaran <b>berhasil (paid)</b> yang dihitung.</small>
        </div>

        {{-- Ringkasan --}}
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="card card-body text-center">
                    <div class="text-muted">Jumlah Pesanan</div>
                    <div class="fs-4 fw-bold">{{ number_format($summary['totalOrders'], 0, ',', '.') }}</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card card-body text-center">
                    <div class="text-muted">Produk Terjual</div>
                    <div class="fs-4 fw-bold">{{ number_format($summary['totalItems'], 0, ',', '.') }}</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card card-body text-center">
                    <div class="text-muted">Total Pendapatan</div>
                    <div class="fs-4 fw-bold text-success">{{ $rupiah($summary['totalRevenue']) }}</div>
                </div>
            </div>
        </div>

        {{-- Rincian pesanan --}}
        <h6 class="fw-bold">Rincian Pesanan</h6>
        <div class="table-responsive mb-4">
            <table class="table table-bordered table-sm align-middle">
                <thead class="table-light">
                    <tr>
                        <th style="width:50px">No</th>
                        <th>Tanggal</th>
                        <th>Kode Pesanan</th>
                        <th>Pelanggan</th>
                        <th>Metode Bayar</th>
                        <th class="text-end">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $i => $o)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td>{{ \Carbon\Carbon::parse($o['created_at'])->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</td>
                            <td>{{ $o['order_code'] }}</td>
                            <td>{{ $o['user_name'] }}</td>
                            <td>{{ $o['payment_method'] ?: '-' }}</td>
                            <td class="text-end">{{ $rupiah($o['total_amount']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-3">Tidak ada penjualan pada periode ini.</td></tr>
                    @endforelse
                </tbody>
                @if (count($orders))
                <tfoot>
                    <tr class="fw-bold table-light">
                        <td colspan="5" class="text-end">Total Pendapatan</td>
                        <td class="text-end">{{ $rupiah($summary['totalRevenue']) }}</td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>

        {{-- Rekap produk --}}
        <h6 class="fw-bold">Rekap Produk Terjual</h6>
        <div class="table-responsive mb-4">
            <table class="table table-bordered table-sm align-middle">
                <thead class="table-light">
                    <tr>
                        <th style="width:50px">No</th>
                        <th>Nama Produk</th>
                        <th class="text-end">Jumlah Terjual</th>
                        <th class="text-end">Pendapatan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($products as $i => $p)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td>{{ $p['name'] }}</td>
                            <td class="text-end">{{ number_format($p['total_qty'], 0, ',', '.') }}</td>
                            <td class="text-end">{{ $rupiah($p['total_revenue']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-3">Tidak ada produk terjual pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Laporan stok real --}}
        <h6 class="fw-bold">Laporan Stok Produk</h6>
        <p class="text-muted small mb-2">
            Posisi stok saat laporan dibuat (bukan per periode). Tersedia = Stok Fisik &minus; Ditahan pesanan yang belum dibayar.
        </p>
        <div class="table-responsive mb-4">
            <table class="table table-bordered table-sm align-middle">
                <thead class="table-light">
                    <tr>
                        <th style="width:50px">No</th>
                        <th>Nama Produk</th>
                        <th>Kategori</th>
                        <th class="text-end">Stok Fisik</th>
                        <th class="text-end">Ditahan</th>
                        <th class="text-end">Tersedia</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($stock as $i => $st)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td>{{ $st['name'] }}</td>
                            <td>{{ $st['category_name'] ?: '-' }}</td>
                            <td class="text-end">{{ number_format($st['stock'], 0, ',', '.') }}</td>
                            <td class="text-end">{{ number_format($st['reserved'], 0, ',', '.') }}</td>
                            <td class="text-end">{{ (int) $st['available'] <= 0 ? 'Habis' : number_format($st['available'], 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-3">Belum ada data produk.</td></tr>
                    @endforelse
                </tbody>
                @if (count($stock))
                <tfoot>
                    <tr class="fw-bold table-light">
                        <td colspan="3" class="text-end">Total</td>
                        <td class="text-end">{{ number_format($stockTotals['stock'], 0, ',', '.') }}</td>
                        <td class="text-end">{{ number_format($stockTotals['reserved'], 0, ',', '.') }}</td>
                        <td class="text-end">{{ number_format($stockTotals['available'], 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>

        <p class="text-muted small mb-0">
            Dicetak pada {{ now()->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB
        </p>
    </div>

</x-admin-layout>