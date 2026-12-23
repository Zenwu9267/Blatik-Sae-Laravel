@push('imports')
<link href="https://cdn.jsdelivr.net/npm/gridjs/dist/theme/mermaid.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/gridjs/dist/gridjs.umd.js"></script>
@endpush

@push('styles')
<style>
    .section-title {
        font-weight: 600;
        margin-bottom: 1rem;
        color: #2c3e50;
    }

    .action-buttons a,
    .action-buttons button {
        padding: 4px 10px;
        font-size: 0.75rem;
        border-radius: 4px;
    }

    .badge-status {
        font-size: 0.75rem;
    }
    .gridjs-container { overflow-x: auto; }
    .gridjs-th {
        white-space: nowrap;
        vertical-align: middle;
    }
    .gridjs-th .gridjs-th-content {
        display: inline-flex;
        align-items: center;
        overflow: visible;
        text-overflow: clip;
        white-space: nowrap;
    }
    .gridjs-td {
        padding: 10px;
    }
</style>
@endpush

@push('scripts')
<script>
    // Escape teks dari database sebelum dimasukkan ke HTML (mencegah XSS: nama/alamat pelanggan
    // yang berisi tag HTML tidak boleh dijalankan di browser admin).
    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, ch => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        }[ch]));
    }

    document.addEventListener('DOMContentLoaded', function() {
        const ordersData = @json($orders ?? []);
        console.log('Orders raw data:', ordersData);

        // ===== Ringkasan pembayaran yang menunggu =====
        // "Sudah pilih metode" = pelanggan sudah memilih channel di Snap (mis. BCA VA): inilah yang
        // paling mungkin benar-benar membayar. Yang belum memilih biasanya hanya menutup halaman.
        function renderPendingSummary(list) {
            const now = Date.now();
            const pending = list.filter(o => o.payment_status === 'pending');
            const chosen = pending.filter(o => o.payment_method).length;
            const overdue = pending.filter(o => o.payment_expires_at && new Date(o.payment_expires_at).getTime() < now).length;
            const el = document.getElementById('pendingSummary');
            if (!el) return;
            el.innerHTML = `
                <span class="badge bg-warning text-dark">Menunggu pembayaran: ${pending.length}</span>
                <span class="badge bg-info text-dark" title="Pelanggan sudah memilih metode bayar (mis. BCA VA)">Sudah pilih metode: ${chosen}</span>
                ${overdue > 0 ? `<span class="badge bg-danger" title="Sistem akan menandainya gagal otomatis dalam sekitar 1-2 menit">Lewat batas bayar: ${overdue}</span>` : ''}
            `;
            document.title = (pending.length > 0 ? `(${pending.length}) ` : '') + document.title.replace(/^\(\d+\)\s*/, '');
        }

        // Batas bayar untuk pesanan pending: HITUNG MUNDUR yang berjalan tiap detik ("Sisa 42:10").
        // Setelah lewat batas tampil "Lewat 0:35": tinggal menunggu sistem menandainya gagal otomatis.
        function deadlineView(expiresIso) {
            const ms = new Date(expiresIso).getTime() - Date.now();
            const total = Math.abs(Math.round(ms / 1000));
            const h = Math.floor(total / 3600), m = Math.floor((total % 3600) / 60), s = total % 60;
            const clock = h > 0 ? `${h} j ${String(m).padStart(2, '0')} mnt` : `${m}:${String(s).padStart(2, '0')}`;
            if (ms >= 0) {
                return { cls: ms < 120000 ? 'text-danger fw-semibold' : 'text-warning fw-semibold', text: `Sisa ${clock}` };
            }
            return { cls: 'text-danger fw-semibold', text: `Lewat ${clock} · menunggu sistem` };
        }

        function deadlineHtml(order) {
            if (order.payment_status !== 'pending' || !order.payment_expires_at) {
                return '<span class="text-muted">-</span>';
            }
            const v = deadlineView(order.payment_expires_at);
            return `<span class="deadline-live ${v.cls}" data-expires="${escapeHtml(order.payment_expires_at)}">${v.text}</span>`;
        }

        // Memperbarui semua hitung mundur yang sedang tampil (juga sel yang baru dirender saat ganti halaman tabel)
        function updateDeadlines() {
            document.querySelectorAll('.deadline-live').forEach(el => {
                const v = deadlineView(el.dataset.expires);
                el.className = 'deadline-live ' + v.cls;
                el.textContent = v.text;
            });
        }
        setInterval(updateDeadlines, 1000);

        renderPendingSummary(ordersData);

        // Indeks kolom (kolom tersembunyi di paling belakang)
        const COL = { raw: 10, id: 11 };

        // Membuat baris tabel dari daftar pesanan (dipakai lagi saat filter diterapkan)
        const buildRows = (list) => list.map((order, index) => {
            let statusBadge = '';
            if (order.payment_status === 'paid') {
                statusBadge = '<span class="badge bg-success badge-status">Paid</span>';
            } else if (order.payment_status === 'pending') {
                statusBadge = '<span class="badge bg-warning badge-status">Pending</span>';
            } else if (order.payment_status === 'cancelled') {
                statusBadge = '<span class="badge bg-secondary badge-status">Dibatalkan</span>';
            } else {
                statusBadge = '<span class="badge bg-danger badge-status">Pembayaran Gagal</span>';
            }

            const date = new Date(order.created_at).toLocaleDateString('id-ID', {
                year: 'numeric',
                month: 'short',
                day: 'numeric'
            });

            const methodHtml = order.payment_method
                ? escapeHtml(order.payment_method)
                : '<span class="text-muted">Belum memilih</span>';

            return [
                index + 1,                                        // 0 No
                order.order_code,                                 // 1 Kode
                order.user_name || order.user_email,              // 2 Pelanggan
                'Rp ' + Number(order.total_amount).toLocaleString('id-ID'), // 3 Total
                gridjs.html(statusBadge),                         // 4 Status Pembayaran
                gridjs.html(methodHtml),                          // 5 Metode
                gridjs.html(deadlineHtml(order)),                 // 6 Batas Bayar
                order.shipping_status,                            // 7 Status Pengiriman
                date,                                             // 8 Tanggal
                '',                                               // 9 Aksi
                order.payment_status,                             // 10 (tersembunyi) status mentah
                order.id                                          // 11 (tersembunyi) id
            ];
        });

        const gridData = buildRows(ordersData);

        const grid = new gridjs.Grid({
            columns: [
                { name: "No", width: "100px" },
                { name: "Kode Pesanan", width: "180px" },
                { name: "Pelanggan", width: "150px" },
                { name: "Total", width: "130px" },
                { name: "Status Pembayaran", width: "210px" },
                { name: "Metode Bayar", width: "170px" },
                { name: "Batas Bayar", width: "160px", sort:false },
                {
                    name: "Status Pengiriman", width: "210px", 
                    formatter: (cell, row) => {

                        const orderId = row.cells[COL.id].data;

                        // Pesanan yang dibatalkan pelanggan atau gagal dibayar tidak akan dikirim
                        if (['cancelled', 'failed'].includes(row.cells[COL.raw].data)) {
                            return gridjs.html('<span class="text-muted">-</span>');
                        }

                        return gridjs.html(`
            <form method="POST" action="/admin/orders/update-shipping-status">
                <input type="hidden" name="_token" value="{{ csrf_token() }}">
                <input type="hidden" name="orderId" value="${orderId}">

                <select
                    class="form-select form-select-sm"
                    name="shippingStatus"
                    onchange="this.form.submit()">

                    <option value="Menunggu" ${cell=="Menunggu"?"selected":""}>Menunggu</option>
                    <option value="Diproses" ${cell=="Diproses"?"selected":""}>Diproses</option>
                    <option value="Dikirim" ${cell=="Dikirim"?"selected":""}>Dikirim</option>
                    <option value="Selesai" ${cell=="Selesai"?"selected":""}>Selesai</option>

                </select>

            </form>
        `);

                    }
                },
                { name: "Tanggal", width: "137px" },
                {
                    name: "Aksi",
                    sort: false,
                    formatter: (cell, row) => {
                        const orderCode = row.cells[1].data;
                        const paymentStatus = row.cells[COL.raw].data; // status mentah
                        const orderId = row.cells[COL.id].data;

                        let statusButtons = '';
                        if (paymentStatus === 'pending') {
                            // Centang hijau: pembayaran sudah diterima -> lunas.
                            // Silang merah: pembayaran tidak akan datang -> "Pembayaran Gagal".
                            statusButtons = `
                                <form method="POST" action="/admin/orders/update-status" style="display:inline;">
                                    @csrf
                                    <input type="hidden" name="orderId" value="${orderId}">
                                    <input type="hidden" name="paymentStatus" value="paid">
                                    <button class="btn btn-success btn-sm" title="Tandai lunas">
                                        <i class="bi bi-check-circle"></i>
                                    </button>
                                </form>
                                <button type="button" class="btn btn-warning btn-sm fail-order-btn"
                                        data-order-id="${orderId}" data-order-code="${escapeHtml(orderCode)}"
                                        title="Tandai Pembayaran Gagal">
                                    <i class="bi bi-x-circle"></i>
                                </button>
                            `;
                        } else if (paymentStatus === 'failed') {
                            // Pesanan gagal masih bisa dilunasi kalau pelanggan ternyata membayar terlambat
                            // (admin melihat uangnya masuk). Stok dicek ulang saat itu.
                            statusButtons = `
                                <button type="button" class="btn btn-outline-success btn-sm late-paid-btn"
                                        data-order-id="${orderId}" data-order-code="${escapeHtml(orderCode)}"
                                        title="Pelanggan ternyata sudah membayar? Tandai lunas">
                                    <i class="bi bi-check-circle"></i>
                                </button>
                            `;
                        }

                        return gridjs.html(`
                            <div class="action-buttons d-flex gap-2">
                                <button class="btn btn-info btn-sm view-detail" data-order-code="${orderCode}">
                                    <i class="bi bi-eye"></i>
                                </button>
                                ${statusButtons}
                                <button type="button" class="btn btn-danger btn-sm delete-order-btn" data-order-id="${orderId}">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        `);
                    }
                },
                {
                    name: "Status Raw",
                    hidden: true
                },
                {
                    name: "ID",
                    hidden: true
                }
            ],
            sort: {
                multiColumn: false
            },
            data: gridData,
            pagination: {
                enabled: true,
                limit: 10
            },
            search: {
    placeholder: 'Cari pesanan...'
},

language: {
    search: {
        placeholder: 'Cari pesanan...'
    },

    pagination: {
        previous: 'Sebelumnya',
        next: 'Berikutnya',
        showing: 'Menampilkan',
        results: 'pesanan',
        of: 'dari'
    },

    loading: 'Memuat...',
    noRecordsFound: 'Pesanan tidak ditemukan',
    error: 'Terjadi kesalahan'
},
        }).render(document.getElementById("orderTable"));

        // ===== Filter: status pembayaran + rentang tanggal =====
        const filterStatus = document.getElementById('filterStatus');
        const filterFrom = document.getElementById('filterFrom');
        const filterTo = document.getElementById('filterTo');
        const filterInfo = document.getElementById('filterInfo');

        // Tanggal pesanan (zona waktu browser) dalam format YYYY-MM-DD
        const dateKey = (iso) => new Date(iso).toLocaleDateString('sv-SE');

        function applyOrderFilter() {
            const status = filterStatus.value;
            const from = filterFrom.value;
            const to = filterTo.value;

            const filtered = ordersData.filter(o => {
                if (status && o.payment_status !== status) return false;
                const d = dateKey(o.created_at);
                if (from && d < from) return false;
                if (to && d > to) return false;
                return true;
            });
            
            grid.config.columns.forEach(col => {
                if (['Batas Bayar', 'Status Pembayaran', 'Metode Bayar', 'Aksi'].includes(col.name)) col.sort = false;
            });
            grid.updateConfig({ data: buildRows(filtered) }).forceRender();
            filterInfo.textContent = `Menampilkan ${filtered.length} dari ${ordersData.length} pesanan`;
        }

        [filterStatus, filterFrom, filterTo].forEach(el => el.addEventListener('change', applyOrderFilter));
        document.getElementById('filterReset').addEventListener('click', () => {
            filterStatus.value = '';
            filterFrom.value = '';
            filterTo.value = '';
            applyOrderFilter();
        });
        applyOrderFilter();

        // ===== Pantau perubahan =====
        // Pemeriksaan ke server, lingkaran hitung mundur, dan muat ulang otomatis dikerjakan komponen
        // lonceng (admin-order-notifier) di SEMUA halaman admin. Di halaman ini kita hanya:
        //  1. memberi tahu komponen itu keadaan pesanan saat halaman dibuka (patokan perubahan),
        //  2. memperbarui ringkasan di atas tabel,
        //  3. menampilkan banner "Muat ulang" kalau ada pesanan baru / status berubah.
        const auto = window.adminAutoRefresh;
        const signatureOf = auto
            ? auto.signatureOf
            : (list) => list.map(o => `${o.id}:${o.payment_status}:${o.payment_method || ''}`).join('|');
        const initialSignature = signatureOf(ordersData);
        if (auto) auto.setBaseline(initialSignature);

        window.addEventListener('admin:orders', (event) => {
            const list = event.detail.orders;
            renderPendingSummary(list);
            if (signatureOf(list) !== initialSignature) {
                document.getElementById('ordersChangedAlert')?.classList.remove('d-none');
            }
        });
    });

    // Order detail modal handler
    document.addEventListener('click', function(e) {
        if (e.target.closest('.view-detail')) {
            const btn = e.target.closest('.view-detail');
            const orderCode = btn.dataset.orderCode;

            fetch(`/admin/orders/show/${orderCode}`)
                .then(res => {
                    if (!res.ok) {
                        throw new Error(`HTTP error! status: ${res.status}`);
                    }
                    return res.json();
                })
                .then(data => {
                    showOrderDetailModal(data);
                })
                .catch(err => {
                    console.error('Error details:', err);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Failed to load order details: ' + err.message
                    });
                });
        }
    });

    function showOrderDetailModal(order) {
        // Build items HTML with image support
        let itemsHtml = '';
        if (order.items && order.items.length > 0) {
            order.items.forEach(item => {
                const imageUrl = item.product_image ?
                    `{{ env('UPLOAD_URL') }}${item.product_image}` :
                    'https://placehold.co/60x60?text=No+Image';

                itemsHtml += `
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <img src="${imageUrl}" 
                                     class="rounded" 
                                     style="width: 60px; height: 60px; object-fit: cover;"
                                     onerror="this.src='https://placehold.co/60x60?text=No+Image'">
                                <div>
                                    <div class="fw-semibold">${escapeHtml(item.product_name)}</div>
                                    <small class="text-muted">Rp ${Number(item.price).toLocaleString('id-ID')}</small>
                                </div>
                            </div>
                        </td>
                        <td class="text-center align-middle">${item.quantity}</td>
                        <td class="text-end align-middle fw-semibold">Rp ${Number(item.subtotal).toLocaleString('id-ID')}</td>
                    </tr>
                `;
            });
        } else {
            itemsHtml = '<tr><td colspan="3" class="text-center">Tidak ada item</td></tr>';
        }

        // 'midtrans' = pelanggan belum memilih channel di Snap (BCA VA, GoPay, QRIS, dst.)
        // Pesanan lunas sebelum fitur pencatatan channel ada tetap bernilai 'midtrans': channel aslinya tidak tercatat.
        const paymentMethodUnset = (!order.payment_method || String(order.payment_method).toLowerCase() === 'midtrans');
        const paymentMethodLabel = paymentMethodUnset
            ? (order.payment_status === 'paid'
                ? '<span class="text-muted">Midtrans (channel tidak tercatat)</span>'
                : '<span class="text-muted">Belum memilih metode</span>')
            : escapeHtml(order.payment_method);

        const statusBadge = order.payment_status === 'paid' ?
            '<span class="badge bg-success">Dibayar</span>' :
            order.payment_status === 'pending' ?
            '<span class="badge bg-warning">Menunggu</span>' :
            order.payment_status === 'cancelled' ?
            '<span class="badge bg-secondary">Dibatalkan pelanggan</span>' :
            '<span class="badge bg-danger">Pembayaran Gagal</span>';

        const date = new Date(order.created_at).toLocaleDateString('id-ID', {
            year: 'numeric',
            month: 'long',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });

        const content = `
            <div class="mb-4">
                <div class="row g-3">
                    <div class="col-md-6">
                        <p class="mb-2"><strong>Kode Pesanan:</strong><br>${escapeHtml(order.order_code)}</p>
                        <p class="mb-2"><strong>Tanggal:</strong><br>${date}</p>
                        <p class="mb-2"><strong>Pelanggan:</strong><br>${escapeHtml(order.user_name)}</p>
                        <p class="mb-2"><strong>Email:</strong><br>${escapeHtml(order.user_email)}</p>
                    </div>
                    <div class="col-md-6">
                        <p class="mb-2"><strong>Telepon:</strong><br>${escapeHtml(order.user_phone || '-')}</p>
                        <p class="mb-2"><strong>Alamat:</strong><br>${escapeHtml(order.user_address || '-')}</p>
                        <p class="mb-2"><strong>Metode Pembayaran:</strong><br>${paymentMethodLabel}</p>
                        <p class="mb-2"><strong>Status:</strong><br>${statusBadge}</p>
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

        // Show modal using jQuery (Bootstrap 5 compatible) or Manual Fallback
        const modalEl = document.getElementById('orderDetailModal');
        if (typeof bootstrap !== 'undefined') {
            const modal = new bootstrap.Modal(modalEl);
            modal.show();
        } else if (typeof $ !== 'undefined' && $.fn.modal) {
            // Fallback to jQuery if Bootstrap object not available but jQuery is
            $('#orderDetailModal').modal('show');
        } else {
            // Manual fallback if neither is available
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

            // Close on data-bs-dismiss buttons (standard bootstrap attribute)
            const dismissBtns = modalEl.querySelectorAll('[data-bs-dismiss="modal"]');
            dismissBtns.forEach(btn => {
                btn.addEventListener('click', closeModal);
            });
        }
    }

    // Kirim perubahan status pembayaran (POST biasa, sama seperti tombol centang hijau)
    function submitPaymentStatus(orderId, paymentStatus) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '/admin/orders/update-status';
        [['_token', '{{ csrf_token() }}'], ['orderId', orderId], ['paymentStatus', paymentStatus]].forEach(([name, value]) => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = name;
            input.value = value;
            form.appendChild(input);
        });
        document.body.appendChild(form);
        form.submit();
    }

    // Tombol silang merah: tandai "Pembayaran Gagal" (pengiriman otomatis jadi "-")
    document.addEventListener('click', function(e) {
        const btn = e.target.closest('.fail-order-btn');
        if (!btn) return;

        Swal.fire({
            title: 'Tandai Pembayaran Gagal?',
            html: `Pesanan <b>${btn.dataset.orderCode}</b> tidak akan dikirim dan stok yang ditahan dilepas.<br>` +
                  `<small class="text-muted">Kalau pelanggan ternyata membayar, pesanan ini masih bisa ditandai lunas lagi.</small>`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, tandai gagal',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) submitPaymentStatus(btn.dataset.orderId, 'failed');
        });
    });

    // Pesanan sudah gagal tetapi pelanggan membayar terlambat: tandai lunas (stok dicek & dikurangi saat itu)
    document.addEventListener('click', function(e) {
        const btn = e.target.closest('.late-paid-btn');
        if (!btn) return;

        Swal.fire({
            title: 'Tandai Lunas?',
            html: `Pesanan <b>${btn.dataset.orderCode}</b> sebelumnya gagal. Lanjutkan hanya kalau pembayarannya benar-benar sudah masuk. ` +
                  `Stok akan dikurangi sekarang.`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#198754',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, tandai lunas',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) submitPaymentStatus(btn.dataset.orderId, 'paid');
        });
    });

    // Delete order handler
    document.addEventListener('click', function(e) {
        if (e.target && e.target.closest('.delete-order-btn')) {
            const btn = e.target.closest('.delete-order-btn');
            const orderId = btn.getAttribute('data-order-id');

            Swal.fire({
                title: 'Hapus Order?',
                text: 'Data order akan dihapus permanen',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Ya, Hapus!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = '/admin/orders/delete';

                    const csrfInput = document.createElement('input');
                    csrfInput.type = 'hidden';
                    csrfInput.name = '_token';
                    csrfInput.value = '{{ csrf_token() }}';

                    const methodInput = document.createElement('input');
                    methodInput.type = 'hidden';
                    methodInput.name = '_method';
                    methodInput.value = 'DELETE';

                    const orderIdInput = document.createElement('input');
                    orderIdInput.type = 'hidden';
                    orderIdInput.name = 'orderId';
                    orderIdInput.value = orderId;

                    form.appendChild(csrfInput);
                    form.appendChild(methodInput);
                    form.appendChild(orderIdInput);
                    document.body.appendChild(form);
                    form.submit();
                }
            });
        }
    });
</script>
@endpush

<x-admin-layout>
    <div class="container py-4">
        @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        @endif

        @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        @endif

        <div id="ordersChangedAlert" class="alert alert-info d-flex justify-content-between align-items-center d-none">
            <span><i class="bi bi-bell me-2"></i>Ada pesanan baru atau status pesanan yang berubah.</span>
            <a href="{{ route('admin.order') }}" class="btn btn-sm btn-info">Muat ulang</a>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-2">
            <h3 class="section-title mb-0"><i class="bi bi-stack"></i> Daftar Pesanan</h3>
            <a href="{{ route('admin.report') }}" class="btn btn-dark btn-sm">
                <i class="bi bi-printer me-1"></i> Laporan Penjualan
            </a>
        </div>
        <div id="pendingSummary" class="d-flex flex-wrap gap-2 mb-3"></div>
        <p class="text-muted small mb-3">
            Pesanan yang tidak dibayar sampai batas waktunya otomatis menjadi <b>Pembayaran Gagal</b>
            (stoknya dilepas). Gunakan silang merah untuk menggagalkan lebih awal.
        </p>

        <!-- Filter pesanan -->
        <div class="card card-body mb-3">
            <div class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label for="filterStatus" class="form-label fw-semibold mb-1">Status</label>
                    <select id="filterStatus" class="form-select form-select-sm">
                        <option value="">Semua</option>
                        <option value="paid">Berhasil</option>
                        <option value="pending">Menunggu Pembayaran</option>
                        <option value="failed">Gagal</option>
                        <option value="cancelled">Dibatalkan</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="filterFrom" class="form-label fw-semibold mb-1">Dari Tanggal</label>
                    <input type="date" id="filterFrom" class="form-control form-control-sm">
                </div>
                <div class="col-md-3">
                    <label for="filterTo" class="form-label fw-semibold mb-1">Sampai Tanggal</label>
                    <input type="date" id="filterTo" class="form-control form-control-sm">
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="button" id="filterReset" class="btn btn-outline-secondary btn-sm w-100">
                        <i class="bi bi-arrow-counterclockwise"></i> Reset
                    </button>
                </div>
            </div>
            <small id="filterInfo" class="text-muted mt-2"></small>
        </div>

        <div id="orderTable"></div>

    </div>

    <!-- Order Detail Modal -->
    <div class="modal fade" id="orderDetailModal" tabindex="-1" aria-labelledby="orderDetailModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="orderDetailModalLabel">
                        <i class="bi bi-receipt me-2"></i>Detail Pesanan
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="orderDetailContent">
                    <!-- Content will be loaded dynamically -->
                </div>
            </div>
        </div>
    </div>
</x-admin-layout>