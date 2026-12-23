@push('imports')
<link href="https://unpkg.com/gridjs/dist/theme/mermaid.min.css" rel="stylesheet">
<script src="https://unpkg.com/gridjs/dist/gridjs.umd.js"></script>
@endpush

@push('styles')
<style>
    .section-title {
        font-weight: 600;
        margin-bottom: 1rem;
        color: #2c3e50;
    }

    hr.section-divider {
        margin: 3rem 0;
        border-top: 2px solid #ddd;
    }

    /* Judul kolom tabel tidak boleh terpotong (...) */
    .gridjs-container { 
        overflow-x: auto; 
        width: 100%;
        }
    .gridjs-th { white-space: nowrap; }
    .grid-table {
        width: 100%;
        table-layout: auto;
    }
    .gridjs-th .gridjs-th-content {
        display: inline-flex;
        align-items: center;
        overflow: visible;
        text-overflow: clip;
        white-space: nowrap;
    }
    .gridjs-th,
    .gridjs-td {
        padding-left: 12px;
        padding-right: 12px;
    }

    .action-buttons a,
    .action-buttons button {
        padding: 4px 10px;
        font-size: 0.75rem;
        border-radius: 4px;
    }
</style>
@endpush

@push('scripts')
<!-- ===================== GRID JS PRODUK ===================== -->
<script>
    new gridjs.Grid({
        columns: [
            { name: "No", width: "80px" },
            {
                name: "Gambar",
                width: "110px",
                sort: false, // gambar tidak perlu di-sort
                formatter: (cell) => {
                    const imgUrl = cell
                        ? `{{ env('UPLOAD_URL') }}${cell}`
                        : 'https://placehold.co/60x60?text=No+Image';

                    return gridjs.html(`
                        <img src="${imgUrl}"
                             style="width:50px;height:50px;object-fit:cover;border-radius:6px;"
                             onerror="this.src='https://placehold.co/60x60?text=No+Image'">
                    `);
                }
            },
            { name: "Nama", width: "230px" },
            { name: "Kategori", width: "130px" },
            { name: "Harga", width: "140px" },
            {
                // Stok FISIK = jumlah barang yang benar-benar ada (sama dengan yang diisi di form edit)
                name: "Stok Fisik",
                width: "130px",
                formatter: (cell) => gridjs.html(`<span class="fw-semibold">${Number(cell)}</span>`)
            },
            {
                // Ditahan = barang di pesanan yang belum dibayar (masih dalam batas waktu bayar)
                name: "Ditahan",
                width: "130px",
                formatter: (cell) => Number(cell) > 0
                    ? gridjs.html(`<span class="badge bg-warning text-dark" title="Sedang ditahan pesanan yang belum dibayar">${Number(cell)}</span>`)
                    : gridjs.html('<span class="text-muted">0</span>')
            },
            {
                // Tersedia = Stok Fisik - Ditahan = yang masih bisa dibeli pelanggan sekarang
                name: "Tersedia",
                width: "120px",
                formatter: (cell) => {
                    const n = Number(cell);
                    if (n <= 0) return gridjs.html('<span class="badge bg-danger">Habis</span>');
                    if (n <= 5) return gridjs.html(`<span class="badge bg-warning text-dark" title="Stok menipis">${n}</span>`);
                    return gridjs.html(`<span class="badge bg-success">${n}</span>`);
                }
            },
            {
                name: "Aksi",
                width: "110px",
                sort: false,
                formatter: (cell, row) => {
                    const realId = row.cells[8].data;
                    return gridjs.html(`
                        <div class="action-buttons d-flex gap-2">
                            <a href="/admin/products/edit/${realId}" class="btn btn-warning btn-sm">
                                <i class="bi bi-pencil-square"></i>
                            </a>
                            <form method="POST" action="/admin/products/delete" style="display:inline;">
                                @csrf
                                @method('DELETE')
                                <input type="hidden" name="id" value="${realId}">
                                <button class="btn btn-danger btn-sm" onclick="return confirm('Hapus produk ini?')">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </div>
                    `);
                }
            }
        ],

        sort: {
            multiColumn: false
        },

        server: {
            url: "{{ env('BLATIK_SAE_API_URL') }}/product/display_product?limit=10000",
            then: (data) => {

                data.products.sort((a, b) => a.name.localeCompare(b.name));

                return data.products.map((prod, index) => [
                    index + 1,
                    prod.image_url,
                    prod.name,
                    prod.category_name,
                    "Rp " + Number(prod.price).toLocaleString("id-ID"),
                    prod.stock,
                    // Server lama (belum ada kolom baru) -> anggap tidak ada yang ditahan
                    prod.reserved ?? 0,
                    prod.available ?? prod.stock,
                    prod.id,
                ]);
            }
        },

        pagination: {
            enabled: true,
            limit: 10
        },
        search: true,

        language: {
    search: {
        placeholder: 'Cari produk...'
    },

    pagination: {
        previous: 'Sebelumnya',
        next: 'Berikutnya',
        showing: 'Menampilkan',
        results: 'produk',
        of: 'dari'
    },

    loading: 'Memuat...',
    noRecordsFound: 'Produk tidak ditemukan',
    error: 'Terjadi kesalahan'
},
    }).render(document.getElementById("productTable"));
</script>

<!-- ===================== GRID JS KATEGORI ===================== -->
<script>

new gridjs.Grid({
    columns: [
        { name: "No", width: "100px" },
        { name: "Nama Kategori", width: "220px" },
        { name: "Deskripsi", width: "auto" },
        {
            name: "Aksi",
            sort: false,
            width: "120px",
            formatter: (cell, row) => {
                const realId = row.cells[3].data;

                return gridjs.html(`
                    <div class="action-buttons d-flex gap-2">
                        <a href="/admin/products/category/edit/${realId}"
                            class="btn btn-warning btn-sm">
                            <i class="bi bi-pencil-square"></i>
                        </a>
                        <form method="POST"
                            action="/admin/products/category/delete"
                            style="display:inline;">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="id" value="${realId}">
                            <button class="btn btn-danger btn-sm"
                                onclick="return confirm('Hapus kategori ini?')">
                                <i class="bi bi-trash"></i>
                            </button>
                        </form>
                    </div>
                `);
            }
        }
    ],

    server: {
        url: "{{ env('BLATIK_SAE_API_URL') }}/category/list_categories",
        then: (data) => {
            data.sort((a, b) => a.name.localeCompare(b.name));
            return data.map((cat, index) => [
                index + 1,
                cat.name,
                cat.description ?? "-",
                cat.id
            ]);
        }
    },

    sort: {
        multiColumn: false
    },

    pagination: {
        enabled: true,
        limit: 10,
        server: {
            url: (prev, page, limit) =>
                `${prev}?page=${page + 1}&limit=${limit}`
        }
    },

    search: true,

    language: {
        search: {
            placeholder: 'Cari kategori...'
        },

        pagination: {
            previous: 'Sebelumnya',
            next: 'Berikutnya',
            showing: 'Menampilkan',
            results: 'kategori',
            of: 'dari'
        },

        loading: 'Memuat...',
        noRecordsFound: 'Kategori tidak ditemukan',
        error: 'Terjadi kesalahan'
    }

}).render(document.getElementById("categoryTable"));
</script>
@endpush


<x-admin-layout>
    <div class="container py-4">

        <!-- ===================== PRODUK ===================== -->
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3 class="section-title"><i class="bi bi-box"></i> Daftar Produk</h3>
            <a href="{{ route('admin.product.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-circle"></i> Tambah Produk
            </a>
        </div>

        <div id="productTable"></div>

        <hr class="section-divider">

        <!-- ===================== KATEGORI ===================== -->
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3 class="section-title"><i class="bi bi-tags"></i> Daftar Kategori Produk</h3>
            <a href="{{ route('admin.product.category.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-circle"></i> Tambah Kategori Produk
            </a>
        </div>

        <div id="categoryTable"></div>

    </div>
</x-admin-layout>