@php
    $rupiah = fn($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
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
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Penjualan {{ $periodLabel }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #000; }
        .kop { text-align: center; border-bottom: 2px solid #000; padding-bottom: 6px; margin-bottom: 12px; }
        .kop h2 { margin: 0; font-size: 16px; }
        .kop div { margin-top: 2px; }
        h4 { margin: 14px 0 6px; font-size: 11px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #444; padding: 4px 5px; }
        th { background: #e9e9e9; }
        .r { text-align: right; }
        .c { text-align: center; }
        .sum td { border: 1px solid #444; padding: 6px; text-align: center; }
        .sum .lbl { font-size: 9px; color: #444; }
        .sum .val { font-size: 12px; font-weight: bold; }
        .foot { margin-top: 14px; font-size: 9px; color: #555; }
        tr { page-break-inside: avoid; }
        thead { display: table-header-group; }
    </style>
</head>
<body>
    <div class="kop">
        <h2>BLATIK SAE</h2>
        <div><b>LAPORAN PENJUALAN</b></div>
        <div>Periode: {{ $periodLabel }}</div>
    </div>

    <table class="sum">
        <tr>
            <td><div class="lbl">Jumlah Pesanan</div><div class="val">{{ number_format($summary['totalOrders'], 0, ',', '.') }}</div></td>
            <td><div class="lbl">Produk Terjual</div><div class="val">{{ number_format($summary['totalItems'], 0, ',', '.') }}</div></td>
            <td><div class="lbl">Total Pendapatan</div><div class="val">{{ $rupiah($summary['totalRevenue']) }}</div></td>
        </tr>
    </table>
    <div class="foot">Hanya pesanan dengan status pembayaran berhasil (paid) yang dihitung.</div>

    <h4>Rincian Pesanan</h4>
    <table>
        <thead>
            <tr>
                <th style="width:28px">No</th>
                <th>Tanggal</th>
                <th>Kode Pesanan</th>
                <th>Pelanggan</th>
                <th>Metode Bayar</th>
                <th>Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($orders as $i => $o)
                <tr>
                    <td class="c">{{ $i + 1 }}</td>
                    <td>{{ \Carbon\Carbon::parse($o['created_at'])->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</td>
                    <td>{{ $o['order_code'] }}</td>
                    <td>{{ $o['user_name'] }}</td>
                    <td>{{ $o['payment_method'] ?: '-' }}</td>
                    <td class="r">{{ $rupiah($o['total_amount']) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="c">Tidak ada penjualan pada periode ini.</td></tr>
            @endforelse
            @if (count($orders))
                <tr>
                    <td colspan="5" class="r"><b>Total Pendapatan</b></td>
                    <td class="r"><b>{{ $rupiah($summary['totalRevenue']) }}</b></td>
                </tr>
            @endif
        </tbody>
    </table>

    <h4>Rekap Produk Terjual</h4>
    <table>
        <thead>
            <tr>
                <th style="width:28px">No</th>
                <th>Nama Produk</th>
                <th>Jumlah Terjual</th>
                <th>Pendapatan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($products as $i => $p)
                <tr>
                    <td class="c">{{ $i + 1 }}</td>
                    <td>{{ $p['name'] }}</td>
                    <td class="r">{{ number_format($p['total_qty'], 0, ',', '.') }}</td>
                    <td class="r">{{ $rupiah($p['total_revenue']) }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="c">Tidak ada produk terjual pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h4>Laporan Stok Produk</h4>
    <div class="foot" style="margin:0 0 6px;">Posisi stok saat laporan dibuat (bukan per periode). Tersedia = Stok Fisik - Ditahan pesanan yang belum dibayar.</div>
    <table>
        <thead>
            <tr>
                <th style="width:28px">No</th>
                <th>Nama Produk</th>
                <th>Kategori</th>
                <th>Stok Fisik</th>
                <th>Ditahan</th>
                <th>Tersedia</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($stock as $i => $st)
                <tr>
                    <td class="c">{{ $i + 1 }}</td>
                    <td>{{ $st['name'] }}</td>
                    <td>{{ $st['category_name'] ?: '-' }}</td>
                    <td class="r">{{ number_format($st['stock'], 0, ',', '.') }}</td>
                    <td class="r">{{ number_format($st['reserved'], 0, ',', '.') }}</td>
                    <td class="r">{{ (int) $st['available'] <= 0 ? 'Habis' : number_format($st['available'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="c">Belum ada data produk.</td></tr>
            @endforelse
            @if (count($stock))
                <tr>
                    <td colspan="3" class="r"><b>Total</b></td>
                    <td class="r"><b>{{ number_format($stockTotals['stock'], 0, ',', '.') }}</b></td>
                    <td class="r"><b>{{ number_format($stockTotals['reserved'], 0, ',', '.') }}</b></td>
                    <td class="r"><b>{{ number_format($stockTotals['available'], 0, ',', '.') }}</b></td>
                </tr>
            @endif
        </tbody>
    </table>

    <div class="foot">Dicetak pada {{ now()->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</div>
</body>
</html>