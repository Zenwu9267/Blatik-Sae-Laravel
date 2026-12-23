@push('imports')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@endpush

@push('styles')
<style>
    .category-wrapper {
        position: relative;
    }

    #categoryDropdown {
        position: absolute;
        top: 100%;
        left: 0;
        width: 100%;
        max-height: 240px;
        overflow-y: auto;
        background: #ffffff;
        border: 1px solid #dee2e6;
        border-radius: .5rem;
        box-shadow: 0 6px 18px rgba(0,0,0,0.08);
        margin-top: 6px;
        z-index: 1050;
        display: none;
        animation: fadeIn .15s ease-out;
    }

    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(-4px); }
        to { opacity: 1; transform: translateY(0); }
    }

    #categoryDropdown .list-group-item {
        padding: 12px 16px;
        border: none;
        border-bottom: 1px solid #f3f3f3;
        cursor: pointer;
        font-size: 0.95rem;
    }

    #categoryDropdown .list-group-item:last-child {
        border-bottom: none;
    }

    #categoryDropdown .list-group-item:hover {
        background: #f8f9fa;
    }

    #categoryDropdown .active {
        background: #0d6efd !important;
        color: white !important;
        font-weight: 600;
    }
</style>
@endpush

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const searchInput = document.getElementById('categorySearch');
        const dropdown = document.getElementById('categoryDropdown');
        const categoryId = document.getElementById('categoryId');
        const categories = @json($categories);
        const form = document.getElementById('productEditForm');

        let items = categories.map(cat => ({
            id: cat.id,
            name: cat.name
        }));

        let currentIndex = -1;

        function renderDropdown(keyword = "") {
            dropdown.innerHTML = "";
            const filtered = items.filter(i => i.name.toLowerCase().includes(keyword));
            if (filtered.length === 0) return dropdown.style.display = "none";

            filtered.forEach(item => {
                const li = document.createElement("li");
                li.className = "list-group-item";
                li.dataset.id = item.id;
                li.dataset.name = item.name;
                li.textContent = item.name;

                li.onclick = () => selectItem(item);

                dropdown.appendChild(li);
            });

            dropdown.style.display = "block";
        }

        function selectItem(item) {
            searchInput.value = item.name;
            categoryId.value = item.id;
            dropdown.style.display = "none";
        }

        searchInput.addEventListener("input", () => {
            categoryId.value = "";
            renderDropdown(searchInput.value.toLowerCase());
        });

        document.addEventListener("click", (e) => {
            if (!dropdown.contains(e.target) && e.target !== searchInput) dropdown.style.display = "none";
        });

        // ================= VALIDASI SAAT SUBMIT =================
        form.addEventListener("submit", (e) => {
            const errors = [];

            const name = form.querySelector('[name="name"]').value.trim();
            if (!name) errors.push("Nama produk harus diisi.");

            if (!categoryId.value) errors.push("Pilih kategori produk yang valid dari daftar.");

            const desc = form.querySelector('[name="desc"]').value.trim();
            if (!desc) errors.push("Deskripsi produk harus diisi.");

            const priceVal = form.querySelector('[name="price"]').value;
            if (priceVal === "" || Number(priceVal) <= 0) {
                errors.push("Harga produk harus diisi dan lebih dari 0.");
            }

            const stockVal = form.querySelector('[name="stock"]').value;
            if (stockVal === "" || Number(stockVal) < 0) {
                errors.push("Stok produk harus diisi dan tidak boleh negatif.");
            }

            // Gambar bersifat opsional saat edit (boleh tidak diganti)

            if (errors.length > 0) {
                e.preventDefault();
                Swal.fire({
                    icon: 'error',
                    title: 'Data belum lengkap',
                    html: errors.map(err => `• ${err}`).join('<br>'),
                    confirmButtonText: 'OK'
                });
            }
        });
    });
</script>
@endpush


<x-admin-layout>
<div class="container py-4">

    @php
        $product = $product['data'];
    @endphp

    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-header bg-white border-0 py-3 text-center">
            <h2>Edit Produk </h2>
        </div>

        <div class="card-body px-4 pb-4">

            <form id="productEditForm" action="{{ route('admin.product.update', $product['id']) }}" 
                  method="POST" enctype="multipart/form-data">
                @csrf

                {{-- ================= NAME ================= --}}
                <div class="mb-3">
                    <label class="form-label fw-semibold fs-5">Nama Produk</label>
                    <input type="text" class="form-control form-control-lg"
                           name="name"
                           value="{{ $product['name'] }}"
                           placeholder="Masukkan nama produk">
                </div>

                {{-- ================= CATEGORY AUTOCOMPLETE ================= --}}
                <div class="mb-3">
                    <label class="form-label fw-semibold fs-5">Kategori Produk</label>

                    <div class="category-wrapper">
                        <input type="text" id="categorySearch" class="form-control form-control-lg"
                               placeholder="Cari kategori..."
                               value="{{ $product['category_name'] ?? '' }}">

                        <input type="hidden" name="categoryId" id="categoryId"
                               value="{{ $product['category_id'] }}">

                        <ul id="categoryDropdown" class="list-group"></ul>
                    </div>
                </div>

                {{-- ================= DESCRIPTION ================= --}}
                <div class="mb-3">
                    <label class="form-label fw-semibold fs-5">Deskripsi</label>
                    <textarea class="form-control form-control-lg" name="desc" rows="4"
                              placeholder="Deskripsi produk">{{ $product['description'] }}</textarea>
                </div>

                {{-- ================= PRICE & STOCK ================= --}}
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold fs-5">Harga</label>
                        <input type="number" class="form-control form-control-lg"
                               name="price"
                               value="{{ $product['price'] }}">
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold fs-5">Stok Fisik</label>
                        <input type="number" class="form-control form-control-lg"
                               name="stock"
                               value="{{ $product['stock'] }}">
                        @php
                            $heldQty = (int) ($product['reserved'] ?? 0);
                            $availQty = (int) ($product['available'] ?? $product['stock']);
                        @endphp
                        <div class="form-text">
                            Isi dengan jumlah barang yang benar-benar ada.
                            Saat ini <strong>{{ $heldQty }}</strong> sedang ditahan pesanan yang belum dibayar,
                            jadi yang tersedia untuk pelanggan: <strong>{{ $availQty }}</strong>.
                        </div>
                    </div>
                </div>

                {{-- ================= CURRENT IMAGE PREVIEW ================= --}}
                <div class="mb-3">
                    <label class="form-label fw-semibold fs-5">Gambar Saat Ini</label>
                    <div class="border rounded p-3 bg-light text-center">
                        @if ($product['image_url'])
                            <img src="{{ env('UPLOAD_URL') . $product['image_url'] }}" style="max-height: 180px; object-fit:contain;" class="img-fluid">
                        @else
                            <p class="text-muted">Tidak ada gambar</p>
                        @endif
                    </div>
                </div>

                {{-- ================= IMAGE UPLOAD ================= --}}
                <div class="mb-3">
                    <label class="form-label fw-semibold fs-5">Upload Gambar Baru *(Opsional)</label>
                    <input type="file" class="form-control form-control-lg"
                           name="image" accept="image/*">
                </div>

                <div class="d-flex justify-content-end mt-4">
                    <button class="btn btn-primary btn-lg px-4">
                        <i class="bi bi-check-circle"></i> Simpan Perubahan
                    </button>
                </div>

            </form>

        </div>
    </div>

</div>
</x-admin-layout>