@push('styles')
<style>
    .product-image-container {
        background-color: #f8f9fa;
        border-radius: 12px;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .product-image {
        max-width: 100%;
        max-height: 500px;
        object-fit: contain;
    }

    .price-tag {
        font-size: 1.5rem;
        font-weight: 700;
        color: #2c3e50;
    }

    .stock-badge {
        font-size: 0.9rem;
        padding: 0.5em 1em;
    }

    .quantity-selector {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        margin-bottom: 1rem;
    }

    .quantity-selector button {
        width: 40px;
        height: 40px;
        border-radius: 8px;
        border: 1px solid #dee2e6;
        background: white;
        transition: all 0.2s;
    }

    .quantity-selector button:hover:not(:disabled) {
        background: #f8f9fa;
        border-color: #adb5bd;
    }

    .quantity-selector input {
        width: 80px;
        height: 40px;
        text-align: center;
        border-radius: 8px;
        border: 1px solid #dee2e6;
        padding: 0;
        font-weight: 600;
        font-size: 1rem;
        line-height: 40px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    /* Remove default number input spinner arrows */
    .quantity-selector input::-webkit-outer-spin-button,
    .quantity-selector input::-webkit-inner-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }

    .quantity-selector input[type=number] {
        -moz-appearance: textfield;
    }

    .share-btn {
        transition: all 0.2s ease;
        cursor: pointer;
    }

    .share-btn:hover {
        transform: translateY(-3px);
        box-shadow: 0 4px 12px rgba(0,0,0,0.15) !important;
    }
</style>
@endpush

@push('scripts')
<script>
const isLoggedIn = @json((bool) session('user'));
console.log('User logged in status:', isLoggedIn);
console.log('Has user session:', isLoggedIn);

document.addEventListener('DOMContentLoaded', function() {
    const quantityInput = document.getElementById('quantity');
    const minusBtn = document.getElementById('qty-minus');
    const plusBtn = document.getElementById('qty-plus');
    const addToCartForm = document.getElementById('add-to-cart-form');
    // Jika stock > 0 gunakan stock asli, jika 0 (pre-order) set limit tinggi misal 100
    // Batas jumlah = stok TERSEDIA (stok fisik dikurangi yang ditahan pesanan belum bayar)
    const realStock = {{ (int) ($product['available'] ?? ($product['stock'] ?? 0)) }};
    const maxStock = realStock > 0 ? realStock : 100;

    // Quantity controls
    if (minusBtn && plusBtn && quantityInput) {
        const hiddenQuantity = document.getElementById('hidden-quantity');

        function syncQuantity() {
            if (hiddenQuantity) {
                hiddenQuantity.value = quantityInput.value;
            }
        }

        minusBtn.addEventListener('click', function() {
            let currentValue = parseInt(quantityInput.value) || 1;
            if (currentValue > 1) {
                quantityInput.value = currentValue - 1;
                syncQuantity();
            }
        });

        plusBtn.addEventListener('click', function() {
            let currentValue = parseInt(quantityInput.value) || 1;
            if (currentValue < maxStock) {
                quantityInput.value = currentValue + 1;
                syncQuantity();
            }
        });

        quantityInput.addEventListener('input', function() {
            let value = parseInt(this.value) || 1;
            if (value < 1) value = 1;
            if (value > maxStock) value = maxStock;
            this.value = value;
            syncQuantity();
        });
    }

    // AJAX Add to Cart
    if (addToCartForm) {
        addToCartForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            // Check if user is logged in
            if (!isLoggedIn) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Login Diperlukan',
                    text: 'Silakan login terlebih dahulu untuk menambahkan produk ke keranjang',
                    confirmButtonText: 'Login Sekarang',
                    confirmButtonColor: '#4b3b2a',
                    showCancelButton: true,
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = '{{ route('login.page') }}';
                    }
                });
                return;
            }
            
            // Function to process add to cart
            const processAddToCart = () => {
                const submitBtn = addToCartForm.querySelector('button[type="submit"]');
                const originalText = submitBtn.innerHTML;
                
                // Disable button and show loading
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Menambahkan...';

                const formData = new FormData(addToCartForm);
                
                fetch('{{ route('cart.add') }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil!',
                            text: data.message || 'Produk berhasil ditambahkan ke keranjang',
                            confirmButtonText: 'OK',
                            confirmButtonColor: '#4b3b2a'
                        });
                        // Reset quantity to 1
                        if (quantityInput) quantityInput.value = 1;
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal',
                            text: data.message || 'Gagal menambahkan produk ke keranjang',
                            confirmButtonText: 'OK'
                        });
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Kesalahan',
                        text: 'Terjadi kesalahan sistem',
                        confirmButtonText: 'OK'
                    });
                })
                .finally(() => {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalText;
                });
            };

            // Login check passed, now check for pre-order
            if (realStock <= 0) {
                Swal.fire({
                    title: 'Info Pre-order',
                    text: 'Untuk pemesanan pre-order, barang akan dikirimkan sekitar 1 minggu setelah pemesanan. Apakah Anda ingin melanjutkan?',
                    icon: 'info',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Pre-order',
                    cancelButtonText: 'Batal',
                    confirmButtonColor: '#0dcaf0', // Info color
                    cancelButtonColor: '#6c757d'
                }).then((result) => {
                    if (result.isConfirmed) {
                        processAddToCart();
                    }
                });
                return;
            }

            // Normal add to cart
            processAddToCart();
        });
    }

    // Share functionality
    const productUrl = encodeURIComponent(window.location.href);
    const productTitle = encodeURIComponent(@json($product['name'] ?? ''));
    const productDescription = encodeURIComponent(@json(Str::limit($product['description'] ?? '', 100)));

    // WhatsApp
    document.getElementById('shareWhatsApp').href = 
        `https://wa.me/?text=${productTitle}%20-%20${productDescription}%0A%0A${productUrl}`;

    // Facebook
    document.getElementById('shareFacebook').href = 
        `https://www.facebook.com/sharer/sharer.php?u=${productUrl}`;

    // Twitter
    document.getElementById('shareTwitter').href = 
        `https://twitter.com/intent/tweet?text=${productTitle}&url=${productUrl}`;

    // Telegram
    document.getElementById('shareTelegram').href = 
        `https://t.me/share/url?url=${productUrl}&text=${productTitle}`;

    // Email
    document.getElementById('shareEmail').href = 
        `mailto:?subject=${productTitle}&body=${productDescription}%0A%0ALihat produk: ${productUrl}`;

    // Copy Link
    document.getElementById('copyLink').addEventListener('click', function() {
        navigator.clipboard.writeText(window.location.href).then(() => {
            Swal.fire({
                icon: 'success',
                title: 'Link Disalin!',
                text: 'Link produk berhasil disalin ke clipboard',
                timer: 2000,
                showConfirmButton: false,
                toast: true,
                position: 'top-end'
            });
            
            // Close modal
            const modal = bootstrap.Modal.getInstance(document.getElementById('shareModal'));
            if (modal) modal.hide();
        });
    });
});
</script>
@endpush

<x-user-layout :title="$title">
    <div class="container py-5">
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('user.home') }}" class="text-decoration-none text-secondary">Home</a></li>
                <li class="breadcrumb-item"><a href="{{ route('user.product') }}" class="text-decoration-none text-secondary">Produk</a></li>
                <li class="breadcrumb-item active" aria-current="page">{{ $product['name'] }}</li>
            </ol>
        </nav>

        <div class="row g-4">
            <!-- Product Image -->
            <div class="col-md-6">
                <div class="product-image-container shadow-sm p-3">
                    <img src="{{ env('UPLOAD_URL') . $product['image_url'] }}" 
                         alt="{{ $product['name'] }}" 
                         class="product-image"
                         onerror="this.src='https://placehold.co/600x400?text=No+Image'">
                </div>
            </div>

            <!-- Product Details -->
            <div class="col-md-6">
                <div class="h-100 d-flex flex-column">
                    <h1 class="display-5 fw-bold mb-2">{{ $product['name'] }}</h1>
                    
                    <div class="d-flex align-items-center gap-3 mb-4">
                        <span class="price-tag">Rp {{ number_format($product['price'], 0, ',', '.') }}</span>
                        @php
                            $availableQty = (int) ($product['available'] ?? ($product['stock'] ?? 0));
                            $physicalQty = (int) ($product['stock'] ?? 0);
                            // Ada barang secara fisik, tapi semuanya sedang ditahan pesanan lain yang belum dibayar
                            $allHeld = $availableQty <= 0 && $physicalQty > 0;
                        @endphp
                        @if($availableQty > 0)
                            <span class="badge bg-success bg-opacity-10 text-success border border-success stock-badge rounded-pill">
                                Stok: {{ $availableQty }}
                            </span>
                        @elseif($allHeld)
                            <span class="badge bg-warning bg-opacity-10 text-warning border border-warning stock-badge rounded-pill">
                                Sedang ditahan pembeli lain
                            </span>
                        @else
                            <span class="badge bg-info bg-opacity-10 text-info border border-info stock-badge rounded-pill">
                                Pre-order
                            </span>
                        @endif
                    </div>

                    <div class="mb-4">
                        <h5 class="fw-bold mb-3">Deskripsi Produk</h5>
                        @php
                            // Deskripsi ditulis admin di textarea (ada baris baru & poin "- ").
                            // HTML menggabungkan baris baru jadi satu paragraf, jadi kita pecah per baris:
                            // baris biasa -> paragraf, baris berawalan "- " / "* " / "•" -> daftar poin.
                            // Semua teks di-escape dengan e(), jadi aman dari XSS.
                            $descRaw = trim((string) ($product['description'] ?? ''));
                            $descHtml = '';
                            if ($descRaw === '') {
                                $descHtml = '<p class="mb-0">Tidak ada deskripsi untuk produk ini.</p>';
                            } else {
                                $inList = false;
                                foreach (preg_split('/\R/u', $descRaw) as $descLine) {
                                    $descLine = trim($descLine);
                                    if ($descLine === '') {
                                        if ($inList) { $descHtml .= '</ul>'; $inList = false; }
                                        continue;
                                    }
                                    if (preg_match('/^[-*•]\s+(.+)$/u', $descLine, $bullet)) {
                                        if (!$inList) { $descHtml .= '<ul class="ps-3 mb-3">'; $inList = true; }
                                        $descHtml .= '<li>' . e($bullet[1]) . '</li>';
                                    } else {
                                        if ($inList) { $descHtml .= '</ul>'; $inList = false; }
                                        $descHtml .= '<p class="mb-2">' . e($descLine) . '</p>';
                                    }
                                }
                                if ($inList) { $descHtml .= '</ul>'; }
                            }
                        @endphp
                        <div class="text-secondary lh-lg">{!! $descHtml !!}</div>
                    </div>

                    <div class="mt-auto pt-4 border-top">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Jumlah:</label>
                            <div class="quantity-selector">
                                <button type="button" id="qty-minus" class="btn">
                                    <i class="bi bi-dash"></i>
                                </button>
                                <input type="number" id="quantity" name="quantity" value="1" min="1" max="{{ $availableQty > 0 ? $availableQty : 100 }}" readonly>
                                <button type="button" id="qty-plus" class="btn">
                                    <i class="bi bi-plus"></i>
                                </button>
                            </div>
                        </div>

                        <div class="row g-2">
                            <div class="col-12 col-sm-6">
                                <form id="add-to-cart-form" action="{{ route('cart.add') }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="product_id" value="{{ $product['id'] }}">
                                    <input type="hidden" name="quantity" id="hidden-quantity" value="1">
                                    <button type="submit" class="btn btn-dark w-100 py-3 rounded-3 fw-semibold" @disabled($allHeld)>
                                        <i class="bi bi-cart-plus me-2"></i> 
                                        @if($allHeld)
                                            Stok sedang ditahan, coba lagi nanti
                                        @else
                                            {{ $availableQty <= 0 ? 'Pre-order Sekarang' : 'Tambah ke Keranjang' }}
                                        @endif
                                    </button>
                                </form>
                            </div>
                            <div class="col-12 col-sm-6">
                                <button class="btn btn-outline-dark w-100 py-3 rounded-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#shareModal">
                                    <i class="bi bi-share me-2"></i> Bagikan
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Share Modal -->
    <div class="modal fade" id="shareModal" tabindex="-1" aria-labelledby="shareModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header border-0">
                    <h5 class="modal-title fw-bold" id="shareModalLabel">
                        <i class="bi bi-share me-2"></i>Bagikan Produk
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body px-4 py-4">
                    <p class="text-muted mb-4">Bagikan produk ini ke teman dan keluarga Anda</p>
                    
                    <div class="row g-3">
                        <!-- WhatsApp -->
                        <div class="col-6 col-md-4">
                            <a href="#" id="shareWhatsApp" class="text-decoration-none" target="_blank">
                                <div class="share-btn text-center p-3 rounded-3 border" style="background: #f0fdf4; border-color: #25D366 !important;">
                                    <i class="bi bi-whatsapp fs-1" style="color: #25D366;"></i>
                                    <p class="mb-0 mt-2 small fw-semibold text-dark">WhatsApp</p>
                                </div>
                            </a>
                        </div>

                        <!-- Facebook -->
                        <div class="col-6 col-md-4">
                            <a href="#" id="shareFacebook" class="text-decoration-none" target="_blank">
                                <div class="share-btn text-center p-3 rounded-3 border" style="background: #eff6ff; border-color: #1877F2 !important;">
                                    <i class="bi bi-facebook fs-1" style="color: #1877F2;"></i>
                                    <p class="mb-0 mt-2 small fw-semibold text-dark">Facebook</p>
                                </div>
                            </a>
                        </div>

                        <!-- Twitter/X -->
                        <div class="col-6 col-md-4">
                            <a href="#" id="shareTwitter" class="text-decoration-none" target="_blank">
                                <div class="share-btn text-center p-3 rounded-3 border" style="background: #f0f9ff; border-color: #1DA1F2 !important;">
                                    <i class="bi bi-twitter-x fs-1" style="color: #1DA1F2;"></i>
                                    <p class="mb-0 mt-2 small fw-semibold text-dark">Twitter</p>
                                </div>
                            </a>
                        </div>

                        <!-- Telegram -->
                        <div class="col-6 col-md-4">
                            <a href="#" id="shareTelegram" class="text-decoration-none" target="_blank">
                                <div class="share-btn text-center p-3 rounded-3 border" style="background: #eff6ff; border-color: #0088cc !important;">
                                    <i class="bi bi-telegram fs-1" style="color: #0088cc;"></i>
                                    <p class="mb-0 mt-2 small fw-semibold text-dark">Telegram</p>
                                </div>
                            </a>
                        </div>

                        <!-- Email -->
                        <div class="col-6 col-md-4">
                            <a href="#" id="shareEmail" class="text-decoration-none">
                                <div class="share-btn text-center p-3 rounded-3 border" style="background: #fef3c7; border-color: #f59e0b !important;">
                                    <i class="bi bi-envelope-fill fs-1" style="color: #f59e0b;"></i>
                                    <p class="mb-0 mt-2 small fw-semibold text-dark">Email</p>
                                </div>
                            </a>
                        </div>

                        <!-- Copy Link -->
                        <div class="col-6 col-md-4">
                            <button type="button" id="copyLink" class="btn w-100 p-0 border-0">
                                <div class="share-btn text-center p-3 rounded-3 border" style="background: #f3f4f6; border-color: #6b7280 !important;">
                                    <i class="bi bi-link-45deg fs-1" style="color: #6b7280;"></i>
                                    <p class="mb-0 mt-2 small fw-semibold text-dark">Copy Link</p>
                                </div>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-user-layout>