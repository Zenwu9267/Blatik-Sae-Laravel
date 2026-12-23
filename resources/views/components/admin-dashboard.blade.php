@push('imports')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
@endpush

@push('styles')
<style>
    .section-title {
        font-weight: 600;
        margin-bottom: 1rem;
        color: #2c3e50;
    }

    .stats-card {
        background: white;
        border-radius: 8px;
        padding: 20px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        border-left: 4px solid #dee2e6;
    }

    .stats-card h6 {
        font-size: 0.875rem;
        color: #6c757d;
        margin-bottom: 0.5rem;
        text-transform: uppercase;
        font-weight: 600;
    }

    .stats-card .value {
        font-size: 1.75rem;
        font-weight: 700;
        color: #212529;
    }

    .chart-wrapper {
        background: white;
        border-radius: 8px;
        padding: 20px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
    }

    .orders-wrapper {
        background: white;
        border-radius: 8px;
        padding: 20px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
    }
</style>
@endpush

<x-admin-layout>
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="section-title"><i class="bi bi-speedometer2"></i> Dashboard</h3>
        </div>

        <!-- Stats Cards -->
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="stats-card">
                    <h6><i class="bi bi-box-seam"></i> Total Produk</h6>
                    <div class="value">{{ number_format($stats['cards']['totalProducts']) }}</div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="stats-card">
                    <h6><i class="bi bi-cart-check"></i> Total Pesanan</h6>
                    <div class="value">{{ number_format($stats['cards']['totalOrders']) }}</div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="stats-card">
                    <h6><i class="bi bi-cash-stack"></i> Total Penjualan Tahun Ini</h6>
                    <div class="value">Rp {{ number_format($stats['cards']['totalRevenue'], 0, ',', '.') }}</div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="stats-card">
                    <h6><i class="bi bi-people"></i> Total Pelanggan</h6>
                    <div class="value">{{ number_format($stats['cards']['totalUsers']) }}</div>
                </div>
            </div>
        </div>

        <!-- Revenue Chart -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="chart-wrapper">
                    <div class="d-flex justify-content-between align-items-center mb-3">

                        <a href="?year={{ $prevYear }}" class="btn btn-outline-primary btn-sm">← Tahun Sebelumnya</a>
                        
                        <h5 class="mb-0"><i class="bi bi-graph-up"></i> Penjualan Tahun {{ $year }}</h5>
                        
                        <a href="?year={{ $nextYear }}" class="btn btn-outline-primary btn-sm">Tahun Berikutnya →</a>

                    </div>
                    <div style="height: 280px;">
                        <canvas id="revenueChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

<!-- ===================== TOP 5 PRODUK TERLARIS ===================== -->

<div class="row mb-4">

    <div class="col-12">

        <div class="card shadow-sm border-0">

            <div class="card-header bg-white d-flex justify-content-between align-items-center">

                <h5 class="mb-0">

                    <i class="bi bi-trophy-fill text-warning"></i>

                    Top 5 Produk Terlaris Tahun {{ $year }}

                </h5>

                <a href="{{ route('admin.top-products') }}"
                    class="btn btn-outline-primary btn-sm">

                    Lihat Detail

                    <i class="bi bi-arrow-right"></i>

                </a>

            </div>

            <div class="card-body">

                <div style="height:260px">

                    <canvas id="topFiveChart"></canvas>

                </div>

            </div>

        </div>

    </div>

</div>

        <!-- Latest Orders -->
        <div class="row">
            <div class="col-12">
                <div class="orders-wrapper">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5><i class="bi bi-clock-history"></i> Pesanan Terbaru</h5>
                        <div class="d-flex gap-2">
                            <a href="{{ route('admin.report') }}" class="btn btn-sm btn-dark">
                                <i class="bi bi-printer"></i> Laporan Penjualan
                            </a>
                            <a href="{{ route('admin.order') }}" class="btn btn-sm btn-primary">
                                Lihat Semua <i class="bi bi-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Kode Pesanan</th>
                                    <th>Pelanggan</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th>Tanggal</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($stats['latestOrders'] as $order)
                                <tr>
                                    <td><code>{{ $order['orderCode'] }}</code></td>
                                    <td>{{ $order['userName'] }}</td>
                                    <td>Rp {{ number_format($order['totalAmount'], 0, ',', '.') }}</td>
                                    <td>
                                        @if($order['paymentStatus'] === 'paid')
                                        <span class="badge bg-success">Paid</span>
                                        @elseif($order['paymentStatus'] === 'pending')
                                        <span class="badge bg-warning text-dark">Pending</span>
                                        @elseif($order['paymentStatus'] === 'cancelled')
                                        <span class="badge bg-secondary">Dibatalkan</span>
                                        @else
                                        <span class="badge bg-danger">Failed</span>
                                        @endif
                                    </td>
                                    <td>{{ \Carbon\Carbon::parse($order['createdAt'])->setTimezone('Asia/Jakarta')->format('d M Y, H:i') }}</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted">No orders yet</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

   @push('scripts')

<script>

const topFiveCtx = document.getElementById('topFiveChart');

if(topFiveCtx){

    const topProducts = @json($stats['topProducts']);

    new Chart(topFiveCtx,{

        type:'bar',

        data:{
            labels:topProducts.map(item=>item.name),
            datasets:[{
                label:'Produk Terjual',
                data:topProducts.map(item=>item.totalSold),
                backgroundColor:[
                    '#0d6efd',
                    '#20c997',
                    '#ffc107',
                    '#dc3545',
                    '#6f42c1'
                ],
                borderRadius:8
            }]
        },

        options:{
            responsive:true,
            maintainAspectRatio:false,
            indexAxis:'y',

            plugins:{
                legend:{
                    display:false
                }
            },

            scales:{
                x:{
                    beginAtZero:true
                }
            }

        }

    });

}

const revenueCtx=document.getElementById('revenueChart');

if(revenueCtx){

    const revenueTrend=@json($stats['revenueTrend']);
    const namaBulan = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];

    new Chart(revenueCtx,{

        type:'bar',

        data:{
            labels: revenueTrend.map(item => namaBulan[item.month - 1]),
            datasets:[{
                label:'Total Penjualan',
                data:revenueTrend.map(item=>item.revenue),
                backgroundColor:'#0d6efd',
                borderRadius:5
            }]
        },

        options:{
            responsive:true,
            maintainAspectRatio:false,

            plugins:{
                legend:{
                    display:false
                },
                tooltip:{
                    callbacks:{
                        label:function(context){
                            return 'Rp '+context.parsed.y.toLocaleString('id-ID');
                        }
                    }
                }
            },

            scales:{
                y:{
                    beginAtZero:true,
                    ticks:{
                        callback:function(value){
                            return 'Rp '+value.toLocaleString('id-ID');
                        }
                    }
                }
            }

        }

    });

}

</script>

@endpush
</x-admin-layout>