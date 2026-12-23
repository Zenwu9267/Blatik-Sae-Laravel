<x-admin-layout>

<div class="container py-4">

    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>
            <h2 class="fw-bold mb-1">
                <i class="bi bi-trophy-fill text-warning"></i>
                Produk Terlaris
            </h2>

            <p class="text-muted mb-0">
                Monitoring penjualan produk berdasarkan transaksi yang berhasil dibayar.
            </p>
        </div>

        <form method="GET" class="d-flex gap-2">

            <select name="month" class="form-select">

                @for($i=1;$i<=12;$i++)

                    <option
                        value="{{ $i }}"
                        {{ $month==$i ? 'selected' : '' }}>

                        {{ \Carbon\Carbon::create()->month($i)->translatedFormat('F') }}

                    </option>

                @endfor

            </select>

            <input
                type="number"
                name="year"
                class="form-control"
                value="{{ $year }}"
                style="width:120px">

            <button class="btn btn-primary">

                <i class="bi bi-search"></i>

                Cari

            </button>

        </form>

    </div>

        <div class="row mb-4">

        <div class="col-md-4">

            <div class="card shadow-sm border-0">

                <div class="card-body">

                    <small class="text-muted">

                        🏆 BEST SELLER

                    </small>

                    <h3 class="fw-bold mt-2">

                        {{ $stats['bestSeller']['name'] ?? '-' }}

                    </h3>

                    <div class="text-muted">

                        {{ number_format($stats['bestSeller']['totalSold'] ?? 0) }}

                        Produk Terjual

                    </div>

                </div>

            </div>

        </div>

        <div class="col-md-4">

            <div class="card shadow-sm border-0">

                <div class="card-body">

                    <small class="text-muted">

                        📦 TOTAL PRODUK TERJUAL

                    </small>

                    <h2 class="fw-bold mt-2">

                        {{ number_format($stats['salesSummary']['totalSold'] ?? 0) }}

                    </h2>

                    <div class="text-muted">

                        Produk

                    </div>

                </div>

            </div>

        </div>

        <div class="col-md-4">

            <div class="card shadow-sm border-0">

                <div class="card-body">

                    <small class="text-muted">
    💰 TOTAL PENDAPATAN
</small>

<h2 class="fw-bold mt-2">
    Rp {{ number_format($stats['cards']['totalRevenue'] ?? 0,0,',','.') }}
</h2>

<div class="text-muted">
    Bulan Ini
</div>

                    </div>

                </div>

            </div>

        </div>

    </div>

    <!-- Grafik Penjualan Harian -->
    <div class="card shadow-sm border-0 mb-4">

        <div class="card-header bg-white">
            <h4 class="mb-0">
                <i class="bi bi-graph-up"></i>
                Penjualan Bulan
                {{ \Carbon\Carbon::create()->month($month)->translatedFormat('F') }}
                {{ $year }}
            </h4>
        </div>

        <div class="card-body">
            <div style="height:280px">
                <canvas id="dailyRevenueChart"></canvas>
            </div>
        </div>

    </div>

        <!-- Grafik Produk Terlaris -->
    <div class="card shadow-sm border-0 mb-4">

        <div class="card-header bg-white">

            <div class="d-flex justify-content-between align-items-center">

                <h4 class="mb-0">

                    <i class="bi bi-trophy"></i>

                    Produk Terlaris Bulan

                    {{ \Carbon\Carbon::create()->month($month)->translatedFormat('F') }}

                    {{ $year }}

                </h4>

            </div>

        </div>

        <div class="card-body">

            <div style="height:420px">

                <canvas id="topProductChart"></canvas>

            </div>

        </div>

    </div>

        <!-- Ranking Produk -->

    <div class="card shadow-sm border-0">

        <div class="card-header bg-white">

            <h4 class="mb-0">

                <i class="bi bi-trophy"></i>

                Ranking Produk Terlaris

                 {{ \Carbon\Carbon::create()->month($month)->translatedFormat('F') }}
                 
                 {{ $year }}

            </h4>

        </div>

        <div class="card-body p-0">

            <div class="table-responsive">

                <table class="table table-hover align-middle mb-0">

                    <thead class="table-light">

                        <tr>

                            <th width="80">No</th>

                            <th>Produk</th>

                            <th width="150">Qty</th>

                            <th width="180">Pendapatan</th>

                        </tr>

                    </thead>

                    <tbody>

                        @forelse($stats['topProducts'] as $index => $item)

                        <tr>

                            <td>

                                {{ $index + 1 }}

                            </td>

                            <td>

                                <strong>

                                    {{ $item['name'] }}

                                </strong>

                            </td>

                            <td>

                                <span class="badge bg-success">

                                    {{ number_format($item['totalSold']) }}

                                </span>

                            </td>

                            <td>

                                Rp {{ number_format($item['totalRevenue'],0,',','.') }}

                            </td>

                        </tr>

                        @empty

                        <tr>

                            <td colspan="4" class="text-center text-muted">

                                Tidak ada data penjualan.

                            </td>

                        </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

        </div>

    </div>

    @push('scripts')

<script>

const topProducts = @json($stats['topProducts']);

const ctxTop = document.getElementById('topProductChart');

if(ctxTop){

new Chart(ctxTop,{

    type:'bar',

    data:{

        labels:topProducts.map(item=>item.name),

        datasets:[{

            label:'Jumlah Produk Terjual',

            data:topProducts.map(item=>item.totalSold),

            backgroundColor:[
                '#0d6efd',
                '#198754',
                '#ffc107',
                '#dc3545',
                '#6f42c1',
                '#20c997',
                '#fd7e14',
                '#6610f2'
            ],

            borderRadius:8,

            borderSkipped:false

        }]

    },

    options:{

        responsive:true,

        maintainAspectRatio:false,

        indexAxis:'y',

        plugins:{

            legend:{
                display:false
            },

            tooltip:{
                callbacks:{
                    label:function(context){

                        return context.raw + ' Produk';

                    }
                }
            }

        },

        scales:{

            x:{

                beginAtZero:true,

                ticks:{
                    precision:0
                },

                title:{
                    display:true,
                    text:'Jumlah Produk Terjual'
                }

            },

            y:{

                title:{
                    display:true,
                    text:'Produk'
                }

            }

        }

    }

});

}

const revenueTrend = @json($stats['revenueTrend']);
const ctxDaily = document.getElementById('dailyRevenueChart');

if(ctxDaily){

    new Chart(ctxDaily,{

        type:'bar',

        data:{
            labels: revenueTrend.map(item => item.day),
            datasets:[{
                label:'Total Penjualan',
                data: revenueTrend.map(item => item.revenue),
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

</div>

</x-admin-layout>