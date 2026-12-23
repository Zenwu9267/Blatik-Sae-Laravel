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
        const form = document.getElementById('productAddForm');

        let items = [];
        let currentIndex = -1;

        // Isi item kategori dinamis dari server (lebih modern)
        const categories = @json($categories);
        items = categories.map(cat => ({
            id: cat.id,
            name: cat.name
        }));

        function renderDropdown(keyword = "") {
            dropdown.innerHTML = "";
            const filtered = items.filter(i => i.name.toLowerCase().includes(keyword));

            if (filtered.length === 0) {
                dropdown.style.display = "none";
                return;
            }

            filtered.forEach((item, idx) => {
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

        // Search input event
        searchInput.addEventListener("input", () => {
            const keyword = searchInput.value.toLowerCase();
            categoryId.value = "";
            renderDropdown(keyword);
        });

        // Keyboard navigation
        searchInput.addEventListener("keydown", (e) => {
            const visible = Array.from(dropdown.children);
            if (visible.length === 0) return;

            if (e.key === "ArrowDown") {
                e.preventDefault();
                currentIndex = (currentIndex + 1) % visible.length;
                highlight(visible);
            }

            if (e.key === "ArrowUp") {
                e.preventDefault();
                currentIndex = (currentIndex - 1 + visible.length) % visible.length;
                highlight(visible);
            }

            if (e.key === "Enter") {
                e.preventDefault();
                if (visible[currentIndex]) {
                    selectItem({
                        id: visible[currentIndex].dataset.id,
                        name: visible[currentIndex].dataset.name
                    });
                }
            }
        });

        function highlight(list) {
            list.forEach(i => i.classList.remove("active"));
            list[currentIndex].classList.add("active");
        }

        // Close dropdown if click outside
        document.addEventListener("click", (e) => {
            if (!dropdown.contains(e.target) && e.target !== searchInput) {
                dropdown.style.display = "none";
            }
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

            const imageInput = form.querySelector('[name="image"]');
            if (imageInput.files.length === 0) {
                errors.push("Gambar produk harus diunggah.");
            }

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

    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-header bg-white border-0 py-3 text-center">
            <h3 class="fw-bold">Tambah Produk Baru</h3>
        </div>

        <div class="card-body px-4 pb-4">

            <form id="productAddForm" action="{{ route('admin.product.store') }}" method="POST" enctype="multipart/form-data">
                @csrf

                {{-- ================= NAME ================= --}}
                <div class="mb-3">
                    <label class="form-label fw-semibold fs-5">Nama Produk</label>
                    <input type="text" class="form-control form-control-lg" name="name" placeholder="Masukkan nama produk">
                </div>

                {{-- ================= CATEGORY (AUTOCOMPLETE) ================= --}}
                <div class="mb-3">
                    <label class="form-label fw-semibold fs-5">Kategori Produk</label>

                    <div class="category-wrapper">
                        <input type="text" id="categorySearch" class="form-control form-control-lg" placeholder="Cari kategori...">
                        <input type="hidden" name="categoryId" id="categoryId">

                        <ul id="categoryDropdown" class="list-group"></ul>
                    </div>
                </div>

                {{-- ================= DESCRIPTION ================= --}}
                <div class="mb-3">
                    <label class="form-label fw-semibold fs-5">Deskripsi</label>
                    <textarea class="form-control form-control-lg" name="desc" rows="4" placeholder="Deskripsi produk"></textarea>
                </div>

                {{-- ================= PRICE & STOCK ================= --}}
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold fs-5">Harga</label>
                        <input type="number" class="form-control form-control-lg" name="price" placeholder="Harga produk">
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold fs-5">Stok</label>
                        <input type="number" class="form-control form-control-lg" name="stock" placeholder="Jumlah stok">
                    </div>
                </div>

                {{-- ================= IMAGE UPLOAD ================= --}}
                <div class="mb-3">
                    <label class="form-label fw-semibold fs-5">Upload Gambar Produk</label>
                    <input type="file" class="form-control form-control-lg" name="image" accept="image/*">
                </div>

                <div class="d-flex justify-content-end mt-4">
                    <button class="btn btn-primary btn-lg px-4">
                        <i class="bi bi-check-circle"></i> Simpan Produk
                    </button>
                </div>

            </form>

        </div>
    </div>

</div>
</x-admin-layout>