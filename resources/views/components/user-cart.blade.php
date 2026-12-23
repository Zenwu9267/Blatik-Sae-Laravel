@push('styles')
<style>
    #cart-section h3 {
        font-family: 'Playfair Display', serif;
        color: #2b2b2b;
    }

    #cart-section .card {
        border-radius: 12px;
    }

    #cart-section input[type="number"] {
        border: 1px solid #ccc;
        width: 70px;
        text-align: center;
        padding: 0.375rem;
    }

    /* Sembunyikan panah bawaan browser, diganti tombol - dan + */
    #cart-section input[type="number"]::-webkit-outer-spin-button,
    #cart-section input[type="number"]::-webkit-inner-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }
    #cart-section input[type="number"] {
        -moz-appearance: textfield;
        appearance: textfield;
    }
    #cart-section .qty-control .qty-btn {
        width: 30px;
        padding: 0;
        line-height: 1;
    }
    #cart-section .qty-control input[type="number"] {
        border-radius: 0;
        width: 56px;
    }

    #cart-section .bi-trash {
        font-size: 1rem;
        vertical-align: middle;
    }

    .order-badge {
        font-size: 0.75rem;
        padding: 0.25rem 0.5rem;
    }

    .cart-item {
        transition: opacity 0.3s;
    }

    .cart-item.removing {
        opacity: 0.5;
    }
</style>
@endpush

@push('scripts')
<script type="text/javascript" src="https://app.sandbox.midtrans.com/snap/snap.js" data-client-key="{{ env('MIDTRANS_CLIENT_KEY') }}"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Notifikasi saat jumlah mencapai / melebihi stok
        function showStockWarning(input) {
            const maxQty = parseInt(input.dataset.max) || 100;
            const available = parseInt(input.dataset.available) || 0;
            const productName = input.dataset.name || 'Produk ini';
            Swal.fire({
                icon: 'warning',
                title: 'Stok Tidak Mencukupi',
                text: available > 0
                    ? `Stok "${productName}" hanya tersedia ${available}. Jumlah pembelian maksimal ${available}.`
                    : `Jumlah pembelian "${productName}" maksimal ${maxQty}.`,
                confirmButtonText: 'OK',
                confirmButtonColor: '#4b3b2a'
            });
        }

        // Tombol - dan +
        document.addEventListener('click', function(e) {
            const btn = e.target.closest('.qty-btn');
            if (!btn) return;
            const input = btn.closest('.qty-control').querySelector('.qty-update');
            const maxQty = parseInt(input.dataset.max) || 100;
            const current = parseInt(input.value) || 1;

            if (btn.dataset.step === '+1') {
                if (current >= maxQty) {
                    showStockWarning(input);
                    return;
                }
                input.value = current + 1;
            } else {
                if (current <= 1) return;
                input.value = current - 1;
            }
            input.dispatchEvent(new Event('input', { bubbles: true }));
        });

        // Panah atas di keyboard saat sudah di batas stok
        document.addEventListener('keydown', function(e) {
            if (e.key !== 'ArrowUp' || !e.target.classList || !e.target.classList.contains('qty-update')) return;
            const maxQty = parseInt(e.target.dataset.max) || 100;
            if ((parseInt(e.target.value) || 1) >= maxQty) {
                e.preventDefault();
                showStockWarning(e.target);
            }
        });

        // Update quantity
        document.querySelectorAll('.qty-update').forEach(input => {
            let typingTimer;
            input.addEventListener('input', function() {
                clearTimeout(typingTimer);
                const itemId = this.dataset.itemId;
                const maxQty = parseInt(this.dataset.max) || 100;
                const available = parseInt(this.dataset.available) || 0;
                const productName = this.dataset.name || 'Produk ini';
                let newQty = parseInt(this.value) || 1;

                if (newQty < 1) newQty = 1;

                // Tidak boleh melebihi stok yang tersedia
                if (newQty > maxQty) {
                    newQty = maxQty;
                    this.value = maxQty;
                    showStockWarning(this);
                }

                // Jumlah tidak berubah dari yang tersimpan -> tidak perlu kirim ke server
                if (newQty === (parseInt(this.dataset.last) || 0)) return;

                typingTimer = setTimeout(() => {
                    updateCartItem(itemId, newQty);
                }, 800);
            });
        });

        // Remove item
        document.querySelectorAll('.remove-item').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                const itemId = this.dataset.itemId;

                Swal.fire({
                    title: 'Hapus Item?',
                    text: 'Apakah Anda yakin ingin menghapus item ini dari keranjang?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc3545',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Ya, Hapus',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        removeCartItem(itemId);
                    }
                });
            });
        });

        function updateCartItem(itemId, quantity) {
            // Get the cart item row
            const itemRow = document.querySelector(`[data-cart-item="${itemId}"]`);
            if (!itemRow) {
                console.error('Item row not found for ID:', itemId);
                return;
            }

            // Get price from the item - find the price element more specifically
            const priceElement = itemRow.querySelector('.text-muted.small');
            if (!priceElement) {
                console.error('Price element not found');
                return;
            }

            const priceText = priceElement.textContent;
            const price = parseInt(priceText.replace(/[^0-9]/g, ''));

            console.log('Price:', price, 'Quantity:', quantity);

            // Calculate new subtotal
            const newSubtotal = price * quantity;
            console.log('New subtotal:', newSubtotal);

            // Find subtotal element - it's in the "text-end" div with fw-semibold class
            const subtotalElement = itemRow.querySelector('.text-end .fw-semibold');
            if (subtotalElement) {
                // Find the second p tag (subtotal, not the label)
                const subtotalValue = itemRow.querySelectorAll('.text-end .fw-semibold')[0];
                if (subtotalValue) {
                    subtotalValue.textContent = 'Rp ' + newSubtotal.toLocaleString('id-ID');
                    console.log('Subtotal updated to:', newSubtotal);
                }
            } else {
                console.error('Subtotal element not found');
            }

            // Calculate new total for all items
            let newTotal = 0;
            document.querySelectorAll('[data-cart-item]').forEach(row => {
                const qtyInput = row.querySelector('.qty-update');
                const qty = parseInt(qtyInput ? qtyInput.value : 1) || 1;
                const itemPriceElement = row.querySelector('.text-muted.small');
                if (itemPriceElement) {
                    const itemPriceText = itemPriceElement.textContent;
                    const itemPrice = parseInt(itemPriceText.replace(/[^0-9]/g, ''));
                    newTotal += itemPrice * qty;
                }
            });

            console.log('New total:', newTotal);

            // Update total display in the summary card
            const totalElement = document.querySelector('.card-body .d-flex.justify-content-between.mb-3:last-child .fw-semibold');
            if (totalElement) {
                totalElement.textContent = 'Rp ' + newTotal.toLocaleString('id-ID');
                console.log('Total updated');
            } else {
                console.error('Total element not found');
            }

            // Send update to backend
            fetch(`/cart/update/${itemId}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        quantity: quantity
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Show brief success indicator (only if subtotalElement exists)
                        if (subtotalElement) {
                            const updateIndicator = document.createElement('small');
                            updateIndicator.className = 'text-success ms-2';
                            updateIndicator.innerHTML = '<i class="bi bi-check-circle"></i>';
                            subtotalElement.appendChild(updateIndicator);

                            setTimeout(() => {
                                updateIndicator.remove();
                            }, 1000);
                        }

                        // Reload after 1.5 seconds to sync with backend
                        setTimeout(() => {
                            window.location.reload();
                        }, 1500);
                    } else {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Gagal Memperbarui',
                            text: data.message || 'Gagal memperbarui keranjang',
                            confirmButtonText: 'OK'
                        }).then(() => window.location.reload());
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
                });
        }

        function removeCartItem(itemId) {
            const itemElement = document.querySelector(`[data-cart-item="${itemId}"]`);
            if (itemElement) {
                itemElement.classList.add('removing');
            }

            fetch(`/cart/remove/${itemId}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil',
                            text: data.message || 'Item dihapus dari keranjang',
                            timer: 1500,
                            showConfirmButton: false
                        }).then(() => {
                            window.location.reload();
                        });
                    } else {
                        if (itemElement) {
                            itemElement.classList.remove('removing');
                        }
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal',
                            text: data.message || 'Gagal menghapus item',
                            confirmButtonText: 'OK'
                        });
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    if (itemElement) {
                        itemElement.classList.remove('removing');
                    }
                    Swal.fire({
                        icon: 'error',
                        title: 'Kesalahan',
                        text: 'Terjadi kesalahan sistem',
                        confirmButtonText: 'OK'
                    });
                });
        }

        // Checkout
        const checkoutBtn = document.getElementById('checkout-btn');
        if (checkoutBtn) {
            checkoutBtn.addEventListener('click', function(e) {
                e.preventDefault();

                if (typeof window.snap === 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: 'Oops...',
                        text: 'Sistem pembayaran belum siap. Silakan refresh halaman.',
                    });
                    return;
                }

                checkoutBtn.disabled = true;
                checkoutBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Memproses...';

                fetch("{{ route('checkout') }}", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        }
                    })
                    .then(response => response.json())
                    .then(data => {
                        console.log('Checkout response:', data);
                        if (data.token) {
                            window.snap.pay(data.token, {
                                onSuccess: function(result) {
                                    console.log('Payment success:', result);
                                    console.log('Order code from checkout:', data.order_code);

                                    const orderIdToCheck = result.order_id || data.order_code;
                                    console.log('Checking payment status for:', orderIdToCheck);

                                    // Check payment status from Midtrans and update order
                                    fetch(`/payment/check?order_id=${orderIdToCheck}`)
                                        .then(response => {
                                            console.log('Payment check response status:', response.status);
                                            return response.json();
                                        })
                                        .then(statusData => {
                                            console.log('Payment status checked:', statusData);

                                            if (statusData.success) {
                                                console.log('✅ Payment status updated to:', statusData.payment_status);
                                            } else {
                                                console.error('❌ Failed to update payment status:', statusData.message);
                                            }

                                            Swal.fire({
                                                icon: 'success',
                                                title: 'Pembayaran Berhasil!',
                                                text: 'Terima kasih atas pembelian Anda.',
                                                confirmButtonText: 'OK'
                                            }).then(() => {
                                                window.location.reload();
                                            });
                                        })
                                        .catch(error => {
                                            console.error('Status check error:', error);
                                            // Still show success even if status check fails
                                            Swal.fire({
                                                icon: 'success',
                                                title: 'Pembayaran Berhasil!',
                                                text: 'Terima kasih atas pembelian Anda.',
                                                confirmButtonText: 'OK'
                                            }).then(() => {
                                                window.location.reload();
                                            });
                                        });
                                },
                                onPending: function(result) {
                                    console.log('Payment pending:', result);

                                    // Also check status for pending (some payment methods settle immediately)
                                    fetch(`/payment/check?order_id=${result.order_id || data.order_code}`)
                                        .then(response => response.json())
                                        .then(statusData => {
                                            console.log('Pending payment status checked:', statusData);

                                            Swal.fire({
                                                icon: 'info',
                                                title: 'Menunggu Pembayaran',
                                                text: 'Pembayaran Anda sedang diproses.',
                                                confirmButtonText: 'OK'
                                            }).then(() => {
                                                window.location.reload();
                                            });
                                        })
                                        .catch(error => {
                                            console.error('Status check error:', error);
                                            Swal.fire({
                                                icon: 'info',
                                                title: 'Menunggu Pembayaran',
                                                text: 'Pembayaran Anda sedang diproses.',
                                                confirmButtonText: 'OK'
                                            }).then(() => {
                                                window.location.reload();
                                            });
                                        });
                                },
                                onError: function(result) {
                                    console.log('Payment error:', result);
                                    Swal.fire({
                                        icon: 'error',
                                        title: 'Pembayaran Gagal',
                                        text: 'Terjadi kesalahan pada pembayaran Anda.',
                                        confirmButtonText: 'OK'
                                    }).then(() => {
                                        window.location.reload();
                                    });
                                },
                                onClose: function() {
                                    Swal.fire({
                                        icon: 'warning',
                                        title: 'Popup Pembayaran Ditutup',
                                        text: 'Kalau kamu belum sempat menyelesaikan pembayaran, tenang saja — pesanan tetap tersimpan. Kamu bisa cek status pembayarannya kapan saja lewat tombol "Cek Status" di Riwayat Pesanan.',
                                        confirmButtonText: 'Mengerti'
                                    }).then(() => {
                                        window.location.reload();
                                    });
                                    checkoutBtn.disabled = false;
                                    checkoutBtn.innerHTML = 'Lanjut ke Pembayaran';
                                }
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal Membuat Transaksi',
                                text: data.error || 'Terjadi kesalahan yang tidak diketahui.',
                                confirmButtonText: 'OK'
                            });
                            checkoutBtn.disabled = false;
                            checkoutBtn.innerHTML = 'Lanjut ke Pembayaran';
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire({
                            icon: 'error',
                            title: 'Kesalahan Sistem',
                            text: 'Terjadi kesalahan: ' + error.message,
                            confirmButtonText: 'OK'
                        });
                        checkoutBtn.disabled = false;
                        checkoutBtn.innerHTML = 'Lanjut ke Pembayaran';
                    });
            });
        }

        // Batalkan pesanan (hanya muncul untuk pesanan yang masih pending)
        document.addEventListener('click', function(e) {
            const cancelBtn = e.target.closest('.cancel-order-btn');
            if (!cancelBtn) return;

            const orderId = cancelBtn.dataset.orderId;
            const orderCode = cancelBtn.dataset.orderCode;

            Swal.fire({
                icon: 'warning',
                title: 'Batalkan pesanan?',
                html: `Pesanan <b>${orderCode}</b> akan dibatalkan dan tidak bisa dibayar lagi.`,
                showCancelButton: true,
                confirmButtonColor: '#d33',
                confirmButtonText: 'Ya, batalkan',
                cancelButtonText: 'Tidak'
            }).then((result) => {
                if (!result.isConfirmed) return;

                const originalHtml = cancelBtn.innerHTML;
                cancelBtn.disabled = true;
                cancelBtn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Membatalkan...';

                fetch('{{ route('user.order.cancel') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ orderId: orderId })
                })
                    .then(res => res.json())
                    .then(data => {
                        Swal.fire({
                            icon: data.success ? 'success' : 'error',
                            title: data.success ? 'Pesanan Dibatalkan' : 'Tidak Bisa Dibatalkan',
                            text: data.message,
                            confirmButtonText: 'OK'
                        }).then(() => window.location.reload());
                    })
                    .catch(err => {
                        console.error('Cancel order error:', err);
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal Terhubung',
                            text: 'Pesanan belum dibatalkan, coba lagi.',
                            confirmButtonText: 'OK'
                        });
                        cancelBtn.disabled = false;
                        cancelBtn.innerHTML = originalHtml;
                    });
            });
        });

        // ===== Cek Status pembayaran =====
        // Pesan dibedakan per kondisi: lunas, menunggu (sudah/belum memilih metode), gagal (beserta penyebabnya), batal.
        const escHtml = (v) => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        const formatJam = (iso) => {
            if (!iso) return null;
            const d = new Date(iso);
            if (isNaN(d)) return null;
            return d.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', timeZone: 'Asia/Jakarta' }).replace('.', ':') + ' WIB';
        };
        const failureText = {
            expired: 'Waktu pembayaran sudah habis, jadi pesanan ini tidak bisa dibayar lagi.',
            denied: 'Pembayaran ditolak oleh bank atau penyedia pembayaran.',
            canceled: 'Transaksi pembayaran dibatalkan.',
            failed: 'Pembayaran gagal diproses.',
            not_created: 'Transaksi pembayaran tidak berhasil dibuat.',
            unknown: 'Pembayaran tidak berhasil.'
        };
        // Pesan ulang: kirim POST ke server, barang dari pesanan ini masuk lagi ke keranjang
        const submitReorder = (orderCode) => {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = "{{ url('/cart/reorder') }}/" + encodeURIComponent(orderCode);
            const token = document.createElement('input');
            token.type = 'hidden';
            token.name = '_token';
            token.value = '{{ csrf_token() }}';
            form.appendChild(token);
            document.body.appendChild(form);
            form.submit();
        };
        const openPayment = (url) => {
            if (typeof url === 'string' && /^https:\/\//.test(url)) window.open(url, '_blank', 'noopener');
        };

        document.addEventListener('click', function(e) {
            const cekBtn = e.target.closest('.cek-status-btn');
            if (!cekBtn) return;

            const orderCode = cekBtn.dataset.orderCode;
            const originalHtml = cekBtn.innerHTML;
            const resetBtn = () => { cekBtn.disabled = false; cekBtn.innerHTML = originalHtml; };

            cekBtn.disabled = true;
            cekBtn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Mengecek...';

            fetch(`/payment/check?order_id=${orderCode}`)
                .then(res => res.json())
                .then(data => {
                    const method = data.payment_method || null;
                    const methodHtml = method ? `<br>Metode pembayaran: <b>${escHtml(method)}</b>` : '';

                    if (data.success && data.payment_status === 'paid') {
                        Swal.fire({
                            icon: 'success',
                            title: 'Pembayaran Berhasil!',
                            html: `Pesanan kamu sudah dibayar.${methodHtml}`,
                            confirmButtonText: 'OK'
                        }).then(() => window.location.reload());
                    } else if (data.success && data.payment_status === 'cancelled') {
                        Swal.fire({
                            icon: 'info',
                            title: 'Pesanan Dibatalkan',
                            text: 'Pesanan ini sudah dibatalkan.',
                            confirmButtonText: 'OK'
                        }).then(() => window.location.reload());
                    } else if (data.success && data.payment_status === 'failed') {
                        const reason = failureText[data.failure_reason] || failureText.unknown;
                        const noMethod = method ? '' : '<br>Kamu belum sempat memilih metode pembayaran.';
                        Swal.fire({
                            icon: 'error',
                            title: 'Pembayaran Gagal',
                            html: `${escHtml(reason)}${methodHtml}${noMethod}<br><br>Mau pesan lagi? Barang yang sama akan dimasukkan ke keranjang kamu.`,
                            showCancelButton: true,
                            confirmButtonText: 'Pesan Ulang',
                            cancelButtonText: 'Tutup'
                        }).then(result => {
                            if (result.isConfirmed) submitReorder(orderCode);
                            else window.location.reload();
                        });
                    } else if (data.success) {
                        // Masih menunggu pembayaran: bedakan "belum memilih metode" dan "sudah memilih, belum dibayar"
                        const batas = formatJam(data.payment_expires_at);
                        const batasHtml = batas ? `<br>Selesaikan pembayaran sebelum <b>${escHtml(batas)}</b>.` : '';
                        const hasUrl = typeof data.payment_url === 'string' && /^https:\/\//.test(data.payment_url);

                        Swal.fire({
                            icon: 'info',
                            title: method ? 'Menunggu Pembayaran' : 'Belum Memilih Metode Pembayaran',
                            html: method
                                ? `Metode pembayaran: <b>${escHtml(method)}</b><br>Pembayaran kamu belum kami terima.${batasHtml}<br>Sudah membayar? Tunggu beberapa saat lalu cek lagi.`
                                : `Kamu belum memilih metode pembayaran (transfer bank, e-wallet, dan lainnya), jadi belum ada pembayaran yang bisa dicek.${batasHtml}`,
                            showCancelButton: hasUrl,
                            confirmButtonText: hasUrl ? (method ? 'Lihat Cara Bayar' : 'Pilih Metode Pembayaran') : 'OK',
                            cancelButtonText: 'Tutup'
                        }).then(result => {
                            if (result.isConfirmed && hasUrl) openPayment(data.payment_url);
                        });
                        resetBtn();
                    } else if (data.not_found) {
                        // Pesanan sudah tidak ada (mis. dihapus admin): muat ulang supaya hilang dari daftar
                        Swal.fire({
                            icon: 'info',
                            title: 'Pesanan Sudah Tidak Ada',
                            text: 'Pesanan ini sudah dihapus atau tidak tersedia lagi.',
                            confirmButtonText: 'OK'
                        }).then(() => window.location.reload());
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal Mengecek Status',
                            text: data.message || 'Terjadi kesalahan saat memeriksa status pembayaran.',
                            confirmButtonText: 'OK'
                        });
                        resetBtn();
                    }
                })
                .catch(err => {
                    console.error('Cek status error:', err);
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal Terhubung',
                        text: 'Tidak dapat memeriksa status pembayaran saat ini, coba lagi.',
                        confirmButtonText: 'OK'
                    });
                    resetBtn();
                });
        });

        // Order detail modal handler
        document.addEventListener('click', function(e) {
            if (e.target.closest('.view-order-detail')) {
                const btn = e.target.closest('.view-order-detail');
                const orderData = btn.getAttribute('data-order');
                console.log('Button clicked, order data:', orderData);

                try {
                    const order = JSON.parse(orderData);
                    console.log('Parsed order:', order);
                    showOrderDetailModal(order);
                } catch (err) {
                    console.error('Error parsing order data:', err);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Gagal memuat detail pesanan'
                    });
                }
            }
        });

        function showOrderDetailModal(order) {
            let statusBadge = '';

            switch (order.shipping_status) {
                case 'Menunggu':
                    statusBadge = '<span class="badge bg-warning">Menunggu</span>';
                    break;

                case 'Diproses':
                    statusBadge = '<span class="badge bg-info">Diproses</span>';
                    break;

                case 'Dikirim':
                    statusBadge = '<span class="badge bg-primary">Dikirim</span>';
                    break;

                case 'Selesai':
                    statusBadge = '<span class="badge bg-success">Selesai</span>';
                    break;

                default:
                    statusBadge = '<span class="badge bg-secondary">-</span>';
            }

            const date = new Date(order.created_at).toLocaleDateString('id-ID', {
                weekday: 'long',
                year: 'numeric',
                month: 'long',
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });

            let itemsHtml = '';
            if (order.items && order.items.length > 0) {
                order.items.forEach(item => {
                    const imgUrl = item.product_image ? `{{ env('UPLOAD_URL') }}${item.product_image}` : '';
                    itemsHtml += `
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    ${imgUrl ? `<img src="${imgUrl}" style="width: 50px; height: 50px; object-fit: cover; border-radius: 4px;" onerror="this.style.display='none'">` : ''}
                                    <div>
                                        <div class="fw-semibold">${item.product_name}</div>
                                        <small class="text-muted">Rp ${Number(item.price).toLocaleString('id-ID')}</small>
                                    </div>
                                </div>
                            </td>
                            <td class="text-center">${item.quantity}</td>
                            <td class="text-end fw-semibold">Rp ${Number(item.subtotal).toLocaleString('id-ID')}</td>
                        </tr>
                    `;
                });
            } else {
                itemsHtml = '<tr><td colspan="3" class="text-center">Tidak ada item</td></tr>';
            }

            const content = `
                <div class="mb-4">
                    <div class="row">
                        <div class="col-md-6">
                            <p class="mb-2"><strong>Kode Pesanan:</strong><br>${order.order_code}</p>
                            <p class="mb-2"><strong>Tanggal:</strong><br>${date}</p>
                        </div>
                        <div class="col-md-6 text-md-end">
                            <p class="mb-2"><strong>Status:</strong><br>${statusBadge}</p>
                            <p class="mb-2"><strong>Total:</strong><br><span class="fs-4 text-primary fw-bold">Rp ${Number(order.total_amount).toLocaleString('id-ID')}</span></p>
                        </div>
                    </div>
                </div>

                <hr>

                <h6 class="fw-bold mb-3">Detail Item</h6>
                <div class="table-responsive">
                    <table class="table">
                        <thead class="table-light">
                            <tr>
                                <th>Produk</th>
                                <th class="text-center" style="width: 100px;">Jumlah</th>
                                <th class="text-end" style="width: 150px;">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${itemsHtml}
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <th colspan="2" class="text-end">Total:</th>
                                <th class="text-end text-primary">Rp ${Number(order.total_amount).toLocaleString('id-ID')}</th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            `;

            document.getElementById('orderDetailContent').innerHTML = content;

            // Show modal using jQuery (Bootstrap 5 compatible)
            const modalEl = document.getElementById('orderDetailModal');
            if (typeof bootstrap !== 'undefined') {
                const modal = new bootstrap.Modal(modalEl);
                modal.show();
            } else if (typeof $ !== 'undefined') {
                // Fallback to jQuery if Bootstrap object not available
                $('#orderDetailModal').modal('show');
            } else {
                // Manual fallback
                modalEl.classList.add('show');
                modalEl.style.display = 'block';
                document.body.classList.add('modal-open');

                // Create backdrop
                const backdrop = document.createElement('div');
                backdrop.className = 'modal-backdrop fade show';
                backdrop.id = 'orderModalBackdrop';
                document.body.appendChild(backdrop);

                // Add close handlers
                const closeModal = () => {
                    modalEl.classList.remove('show');
                    modalEl.style.display = 'none';
                    document.body.classList.remove('modal-open');
                    const existingBackdrop = document.getElementById('orderModalBackdrop');
                    if (existingBackdrop) {
                        existingBackdrop.remove();
                    }
                };

                // Close on backdrop click
                backdrop.addEventListener('click', closeModal);

                // Close on close button click
                const closeBtn = modalEl.querySelector('.btn-close');
                if (closeBtn) {
                    closeBtn.addEventListener('click', closeModal);
                }
            }
        }
    });
</script>
@endpush

<x-user-layout :title='$title'>
    <section id="cart-section" class="py-5 bg-light">
        <div class="container">
            <h3 class="fw-bold text-center mb-5">Keranjang Belanja</h3>

            @if(session('success'))
            <div class="alert alert-success mb-4">
                {{ session('success') }}
            </div>
            @endif

            @if(session('error'))
            <div class="alert alert-danger mb-4">
                {{ session('error') }}
            </div>
            @endif

            @if(count($cartItems) > 0)
            <div class="row">
                <!-- Daftar produk di keranjang -->
                <div class="col-lg-8">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            @foreach ($cartItems as $item)
                            <div class="d-flex gap-3 mb-3 pb-3 border-bottom cart-item" data-cart-item="{{ $item['id'] }}">
                                <img src="{{ env('UPLOAD_URL') . $item['image_url'] }}" class="rounded me-3" alt="{{ $item['name'] }}" style="width: 80px; height: 80px; object-fit: cover;" onerror="this.src='https://placehold.co/80x80?text=No+Image'">

                                <div class="flex-grow-1">
                                    <h6 class="fw-semibold mb-1">{{ $item['name'] }}</h6>
                                    <p class="text-muted small mb-2">Rp {{ number_format($item['price'], 0, ',', '.') }}</p>

                                    <div class="d-flex align-items-center gap-2">
                                        <label class="small text-muted">Jumlah:</label>
                                        <div class="input-group input-group-sm qty-control flex-nowrap" style="width: auto;">
                                        <button type="button" class="btn btn-outline-secondary qty-btn" data-step="-1" aria-label="Kurangi">&minus;</button>
                                        <input type="number"
                                            class="form-control form-control-sm qty-update"
                                            data-item-id="{{ $item['id'] }}"
                                            data-name="{{ $item['name'] }}"
                                            data-available="{{ (int) ($item['available'] ?? 0) }}"
                                            data-max="{{ (int) ($item['max_quantity'] ?? 100) }}"
                                            data-last="{{ (int) $item['quantity'] }}"
                                            value="{{ $item['quantity'] }}"
                                            min="1"
                                            max="{{ (int) ($item['max_quantity'] ?? 100) }}">
                                        <button type="button" class="btn btn-outline-secondary qty-btn" data-step="+1" aria-label="Tambah">+</button>
                                        </div>
                                    </div>
                                    @if((int) ($item['available'] ?? 0) > 0)
                                    <small class="text-muted stock-hint d-block mt-1">Stok tersedia: {{ (int) $item['available'] }}</small>
                                    @else
                                    <small class="text-muted stock-hint d-block mt-1">Pre-order</small>
                                    @endif
                                </div>

                                <div class="text-end">
                                    <p class="fw-semibold mb-1 text-dark">Subtotal:</p>
                                    <p class="fw-semibold">Rp {{ number_format($item['subtotal'], 0, ',', '.') }}</p>

                                    <button type="button" class="btn btn-sm btn-link text-danger p-0 mt-1 remove-item" data-item-id="{{ $item['id'] }}">
                                        <i class="bi bi-trash"></i> Hapus
                                    </button>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- Ringkasan belanja -->
                <div class="col-lg-4 mt-4 mt-lg-0">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <h6 class="fw-bold mb-3">Ringkasan Belanja</h6>

                            <div class="d-flex justify-content-between mb-2">
                                <span>Total Barang:</span>
                                <span>{{ count($cartItems) }}</span>
                            </div>
                            <div class="d-flex justify-content-between mb-3">
                                <span>Total Harga:</span>
                                <span class="fw-semibold">Rp {{ number_format($total, 0, ',', '.') }}</span>
                            </div>

                            <button id="checkout-btn" class="btn btn-dark w-100 rounded-pill">
                                Lanjut ke Pembayaran
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            @else
            <div class="text-center py-5">
                <i class="bi bi-cart-x display-1 text-muted mb-3"></i>
                <h5 class="fw-semibold">Keranjang Belanjamu Kosong</h5>
                <p class="text-muted small mb-4">Yuk mulai belanja produk batik terbaik kami!</p>
                <a href="{{ route('user.product') }}" class="btn btn-outline-dark rounded-pill">Lihat Produk</a>
            </div>
            @endif

            <!-- Order History Section -->
            @if(isset($orderHistory) && count($orderHistory) > 0)
            <div class="mt-5">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h4 class="fw-bold mb-0"><i class="bi bi-clock-history me-2"></i>Riwayat Pesanan</h4>
                    @if(isset($totalOrders))
                    <small class="text-muted">Total: {{ $totalOrders }} pesanan</small>
                    @endif
                </div>

                <div class="row g-3">
                    @foreach($orderHistory as $order)
                    @php
                        $payStatus = $order['payment_status'] ?? null;
                        $methodName = $order['payment_method'] ?? null;
                        $expiresAt = !empty($order['payment_expires_at'])
                            ? \Carbon\Carbon::parse($order['payment_expires_at'])->setTimezone('Asia/Jakarta')
                            : null;
                        $isExpired = $expiresAt && $expiresAt->isPast();
                    @endphp
                    <div class="col-12">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                                    <div class="flex-grow-1" style="min-width: 0;">
                                        <h6 class="fw-bold mb-1">{{ $order['order_code'] }}</h6>
                                        <p class="text-muted small mb-2">
                                            <i class="bi bi-calendar me-1"></i>
                                            {{ \Carbon\Carbon::parse($order['created_at'])->setTimezone('Asia/Jakarta')->format('d M Y, H:i') }}
                                        </p>
                                        <p class="mb-2">
                                            <small class="text-muted d-block">Item:</small>
                                            <span class="small">{{ \Illuminate\Support\Str::limit($order['items_summary'] ?? '-', 90) }}</span>
                                        </p>
                                        <p class="fw-bold text-primary mb-0">Rp {{ number_format($order['total_amount'], 0, ',', '.') }}</p>
                                    </div>
                                    <div class="text-end" style="min-width: 160px;">

                                        {{-- ================= STATUS PEMBAYARAN ================= --}}
                                        <small class="text-muted d-block mb-1">Status Pembayaran</small>
                                        @if(($order['payment_status'] ?? null) === 'paid')
                                            <span class="badge bg-success order-badge mb-2 d-inline-flex align-items-center gap-1">
                                                <i class="bi bi-check-circle-fill"></i> Lunas
                                            </span>
                                            @if($methodName)
                                                <small class="d-block text-muted mb-2">Metode: <strong>{{ $methodName }}</strong></small>
                                            @endif
                                        @elseif(($order['payment_status'] ?? null) === 'failed')
                                            <span class="badge bg-danger order-badge mb-2 d-inline-flex align-items-center gap-1">
                                                <i class="bi bi-x-circle-fill"></i> Pembayaran Gagal
                                            </span>
                                            <small class="d-block text-muted mb-1">Metode: <strong>{{ $methodName ?: 'Belum dipilih' }}</strong></small>
                                            <small class="d-block text-muted mb-2">Pembayaran tidak berhasil. Klik Cek Status untuk melihat penyebabnya.</small>
                                            <form method="POST" action="{{ route('cart.reorder', $order['order_code']) }}" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-success mb-2">
                                                    <i class="bi bi-cart-plus"></i> Pesan Ulang
                                                </button>
                                            </form>
                                            <button type="button"
                                                class="btn btn-sm btn-outline-success cek-status-btn mb-2"
                                                data-order-code="{{ $order['order_code'] }}">
                                                <i class="bi bi-arrow-repeat"></i> Cek Status
                                            </button>
                                        @elseif(($order['payment_status'] ?? null) === 'cancelled')
                                            <span class="badge bg-secondary order-badge mb-2 d-inline-flex align-items-center gap-1">
                                                <i class="bi bi-slash-circle-fill"></i> Dibatalkan
                                            </span>
                                            <form method="POST" action="{{ route('cart.reorder', $order['order_code']) }}" class="d-block">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-outline-success mb-2">
                                                    <i class="bi bi-cart-plus"></i> Pesan Ulang
                                                </button>
                                            </form>
                                        @else
                                            <span class="badge bg-warning order-badge mb-2 d-inline-flex align-items-center gap-1">
                                                <i class="bi bi-hourglass-split"></i> Menunggu Pembayaran
                                            </span>
                                            <small class="d-block text-muted mb-1">Metode: <strong>{{ $methodName ?: 'Belum dipilih' }}</strong></small>
                                            @if($expiresAt)
                                                <small class="d-block text-muted mb-2">
                                                    {{ $isExpired ? 'Batas waktu pembayaran sudah lewat. Klik Cek Status.' : 'Bayar sebelum '.$expiresAt->format('H:i').' WIB' }}
                                                </small>
                                            @endif
                                            @if(!$isExpired && !empty($order['payment_url']))
                                                <a href="{{ $order['payment_url'] }}" target="_blank" rel="noopener noreferrer"
                                                    class="btn btn-sm btn-success mb-2">
                                                    <i class="bi bi-credit-card"></i> {{ $methodName ? 'Lihat Cara Bayar' : 'Pilih Metode Bayar' }}
                                                </a>
                                            @endif
                                            <br>
                                            <button type="button"
                                                class="btn btn-sm btn-outline-success cek-status-btn mb-2"
                                                data-order-code="{{ $order['order_code'] }}">
                                                <i class="bi bi-arrow-repeat"></i> Cek Status
                                            </button>
                                            <button type="button"
                                                class="btn btn-sm btn-outline-danger cancel-order-btn mb-2"
                                                data-order-id="{{ $order['id'] }}"
                                                data-order-code="{{ $order['order_code'] }}">
                                                <i class="bi bi-x-circle"></i> Batalkan
                                            </button>
                                        @endif

                                        {{-- ================= STATUS PENGIRIMAN ================= --}}
                                        <small class="text-muted d-block mb-1">Status Pengiriman</small>
                                        @if(in_array($order['payment_status'] ?? null, ['cancelled', 'failed']))
                                        <span class="badge bg-secondary order-badge mb-2">-</span>

                                        @elseif($order['shipping_status'] === 'Menunggu')
                                        <span class="badge bg-secondary order-badge mb-2">Menunggu Diproses</span>

                                        @elseif($order['shipping_status'] === 'Diproses')
                                        <span class="badge bg-info order-badge mb-2">Diproses</span>

                                        @elseif($order['shipping_status'] === 'Dikirim')
                                        <span class="badge bg-primary order-badge mb-2">Dikirim</span>

                                        @elseif($order['shipping_status'] === 'Selesai')
                                        <span class="badge bg-success order-badge mb-2">Selesai</span>

                                        @else
                                        <span class="badge bg-secondary order-badge mb-2">-</span>
                                        @endif
                                        <br>
                                        <button class="btn btn-sm btn-outline-primary view-order-detail"
                                            data-order='@json($order)'>
                                            <i class="bi bi-eye"></i> Detail
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>

                <!-- Pagination -->
                @if(isset($totalPages) && $totalPages > 1)
                <nav aria-label="Order history pagination" class="mt-4">
                    <ul class="pagination justify-content-center">
                        @if($currentPage > 1)
                        <li class="page-item">
                            <a class="page-link" href="?page={{ $currentPage - 1 }}">
                                <i class="bi bi-chevron-left"></i>
                            </a>
                        </li>
                        @endif

                        @for($i = 1; $i <= $totalPages; $i++)
                            <li class="page-item {{ $i == $currentPage ? 'active' : '' }}">
                            <a class="page-link" href="?page={{ $i }}">{{ $i }}</a>
                            </li>
                            @endfor

                            @if($currentPage < $totalPages)
                                <li class="page-item">
                                <a class="page-link" href="?page={{ $currentPage + 1 }}">
                                    <i class="bi bi-chevron-right"></i>
                                </a>
                                </li>
                                @endif
                    </ul>
                </nav>
                @endif
            </div>
            @endif

            <!-- Order Detail Modal -->
            <div class="modal fade" id="orderDetailModal" tabindex="-1">
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Detail Pesanan</h5>
                            <!-- <button type="button" class="btn-close" data-bs-dismiss="modal"></button> -->
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body" id="orderDetailContent">
                            <!-- Content will be loaded dynamically -->
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

</x-user-layout>