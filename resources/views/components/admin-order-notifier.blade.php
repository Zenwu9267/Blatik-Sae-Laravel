{{--
    Pemantau pesanan baru untuk SEMUA halaman admin (dashboard, produk, pesanan, dst.).

    Tiap 15 detik meminta daftar pesanan ke /admin/orders/data lalu:
      - membunyikan lonceng + menampilkan notifikasi kalau ada pesanan baru,
      - memperbarui lencana "N menunggu" (pojok kanan bawah dan di menu Pesanan),
      - mengirim event 'admin:orders' supaya halaman Pesanan bisa ikut memperbarui ringkasannya
        tanpa melakukan polling sendiri.

    Notifikasi: panel yang MENETAP di pojok kanan bawah berisi sampai 5 pesanan baru (kode, pelanggan,
    total, metode bayar, berapa lama). Panel tidak hilang sendiri dan tidak bergantung pada bunyi:
    tetap tampil walau bunyi OFF atau browser belum mengizinkan bunyi. Panel hilang kalau admin
    menekan "Tandai sudah dilihat", membuka halaman Pesanan, atau pesanannya sudah ditangani.

    Segarkan otomatis (semua halaman admin): lingkaran di sebelah lonceng menghitung mundur.
      - Biru   = menghitung mundur ke pemeriksaan pesanan berikutnya (klik = periksa sekarang).
      - Hijau  = ADA perubahan data; halaman dimuat ulang otomatis kalau admin diam 20 detik
                 (gerak mouse / mengetik mengulang hitungan). Klik = muat ulang sekarang.
      - Abu "II" = ditunda karena admin sedang mengisi form, kolom cari terisi, atau ada popup terbuka.
      - Oranye "!" = ada perubahan tetapi tombol Auto OFF; klik untuk memuat ulang.
    Halaman dimuat ulang HANYA kalau data pesanan berubah, bukan tiap beberapa detik, supaya isian form
    tidak hilang percuma.

    Bunyi: sekali saat pesanan baru masuk. Kalau belum dilihat, diulang pelan-pelan tiap 90 detik,
    maksimal 3 kali, dan berhenti begitu admin mengklik lonceng/notifikasi atau membuka halaman Pesanan.
    Volume bisa dipilih (Pelan / Sedang / Keras) lewat tombol Volume.

    "Pesanan baru" = id pesanan lebih besar dari yang terakhir dilihat. Id terakhir disimpan di
    localStorage, jadi pesanan yang masuk saat admin sedang membuka halaman lain atau baru login
    tetap diberitahukan, dan tidak berbunyi dua kali kalau admin pindah halaman.
--}}
{{-- Panel ini tidak ikut tercetak / tersimpan ke PDF lewat print browser --}}
<style>
    @media print {
        #adminOrderNotifier { display: none !important; }
    }
</style>
<div id="adminOrderNotifier"
     style="position:fixed; right:16px; bottom:16px; z-index:1080; display:flex; flex-direction:column; align-items:flex-end; gap:8px; pointer-events:none;">
    {{-- Panel pesanan baru yang belum dilihat (menetap sampai ditandai dilihat) --}}
    <div id="adminOrderPanel" class="card shadow d-none" style="pointer-events:auto; width:340px; max-width:92vw;">
        <div class="card-header d-flex justify-content-between align-items-center py-2 bg-success text-white">
            <span><i class="bi bi-bell-fill me-1"></i><b id="adminOrderPanelTitle"></b></span>
            <button type="button" id="adminOrderPanelClose" class="btn-close btn-close-white" title="Tandai sudah dilihat" aria-label="Tandai sudah dilihat"></button>
        </div>
        <ul id="adminOrderPanelList" class="list-group list-group-flush"></ul>
        <div class="card-footer p-2 d-flex gap-2">
            <a href="{{ route('admin.order') }}" id="adminOrderPanelOpen" class="btn btn-success btn-sm flex-grow-1">Buka daftar pesanan</a>
            <button type="button" id="adminOrderPanelSeen" class="btn btn-outline-secondary btn-sm">Tandai sudah dilihat</button>
        </div>
    </div>
    {{-- Pesan status: muncul hanya kalau ada yang perlu diketahui admin (bunyi belum aktif / pemantauan terputus) --}}
    <div id="adminOrderStatus" class="badge bg-warning text-dark d-none" style="pointer-events:auto; cursor:pointer; white-space:normal; text-align:right; max-width:260px;"></div>
    <div class="d-flex flex-wrap justify-content-end align-items-center gap-1 shadow rounded bg-white p-1" style="pointer-events:auto;">
        {{-- Lingkaran hitung mundur: pemeriksaan berikutnya / muat ulang otomatis --}}
        <button type="button" id="adminOrderRing" class="btn btn-light btn-sm border rounded-circle d-flex align-items-center justify-content-center p-0" style="width:40px; height:40px;">
            <svg width="34" height="34" viewBox="0 0 36 36" aria-hidden="true">
                <circle cx="18" cy="18" r="15" fill="none" stroke="#dee2e6" stroke-width="4"></circle>
                <circle id="adminOrderRingArc" cx="18" cy="18" r="15" fill="none" stroke="#0d6efd" stroke-width="4" stroke-linecap="round"
                        stroke-dasharray="94.25" stroke-dashoffset="0" transform="rotate(-90 18 18)" style="transition: stroke-dashoffset 1s linear;"></circle>
                <text id="adminOrderRingText" x="18" y="22" text-anchor="middle" font-size="11" font-weight="700" fill="#212529">15</text>
            </svg>
        </button>
        <a href="{{ route('admin.order') }}" id="adminOrderBellLink" class="btn btn-dark btn-sm" title="Lihat pesanan">
            <i class="bi bi-bell-fill"></i>
            <span id="adminOrderBellCount">0</span> menunggu
        </a>
        <button type="button" id="adminOrderAutoBtn" class="btn btn-light btn-sm border"></button>
        <button type="button" id="adminOrderSoundBtn" class="btn btn-light btn-sm border"></button>
        <button type="button" id="adminOrderVolumeBtn" class="btn btn-light btn-sm border" title="Klik untuk mengganti volume bunyi lonceng"></button>
        <button type="button" id="adminOrderTestBtn" class="btn btn-light btn-sm border" title="Bunyikan contoh suara sekarang">
            <i class="bi bi-play-fill"></i> Tes
        </button>
    </div>
</div>

<script>
(function () {
    const POLL_MS = 15000; // seberapa sering memeriksa pesanan baru
    const DATA_URL = @json(route('admin.order.data'));
    const ORDERS_URL = @json(route('admin.order'));
    const KEY_LAST = 'adminLastSeenOrderId';
    const KEY_SOUND = 'adminOrderSound';
    const KEY_VOLUME = 'adminOrderVolume';
    const KEY_UNSEEN = 'adminOrderUnseen';
    const REMIND_MS = 90000;       // jeda pengingat ulang
    const MAX_REMINDERS = 3;       // berapa kali diingatkan ulang (di luar bunyi pertama)
    const REMIND_TICK_MS = 10000;  // seberapa sering memeriksa apakah perlu mengingatkan
    // Volume bunyi lonceng (0-1). Volume komputer/speaker tetap jadi batas atas.
    const VOLUMES = { pelan: { label: 'Pelan', gain: 0.12 }, sedang: { label: 'Sedang', gain: 0.35 }, keras: { label: 'Keras', gain: 0.85 } };

    const store = {
        get(k) { try { return localStorage.getItem(k); } catch (e) { return null; } },
        set(k, v) { try { localStorage.setItem(k, v); } catch (e) {} }
    };
    const esc = (v) => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    // ===== Bunyi (dibuat dengan Web Audio, tanpa file suara) =====
    // Browser baru mengizinkan bunyi setelah admin berinteraksi dengan halaman (klik/ketik) sekali.
    let audioCtx = null;
    const soundOn = () => store.get(KEY_SOUND) !== 'off';
    function ensureAudio() {
        try {
            if (!audioCtx) {
                const AC = window.AudioContext || window.webkitAudioContext;
                if (AC) audioCtx = new AC();
            }
            if (audioCtx && audioCtx.state === 'suspended') audioCtx.resume();
        } catch (e) {}
        return audioCtx;
    }
    ['click', 'keydown', 'touchstart'].forEach(ev => document.addEventListener(ev, ensureAudio, { passive: true }));

    const volumeKey = () => (VOLUMES[store.get(KEY_VOLUME)] ? store.get(KEY_VOLUME) : 'sedang');

    // Bunyi pesanan baru: dua nada naik diulang (sekitar 1 detik). Pengingat (short=true): satu pasang saja.
    // Mengembalikan false kalau browser belum mengizinkan bunyi.
    function chime(short = false) {
        const ctx = audioCtx;
        if (!ctx || ctx.state !== 'running') return false;
        const now = ctx.currentTime;
        const peak = VOLUMES[volumeKey()].gain;
        const notes = short ? [[880, 0], [1175, 0.2]] : [[880, 0], [1175, 0.2], [880, 0.6], [1175, 0.8]];
        notes.forEach(([freq, at]) => {
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'sine';
            osc.frequency.value = freq;
            gain.gain.setValueAtTime(0.0001, now + at);
            gain.gain.exponentialRampToValueAtTime(peak, now + at + 0.03);
            gain.gain.exponentialRampToValueAtTime(0.0001, now + at + 0.5);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start(now + at);
            osc.stop(now + at + 0.55);
        });
        return true;
    }

    const soundBtn = document.getElementById('adminOrderSoundBtn');
    const testBtn = document.getElementById('adminOrderTestBtn');
    function renderSoundBtn() {
        soundBtn.innerHTML = soundOn()
            ? '<i class="bi bi-volume-up-fill"></i> Bunyi: ON'
            : '<i class="bi bi-volume-mute-fill text-danger"></i> Bunyi: OFF';
        soundBtn.title = soundOn() ? 'Klik untuk mematikan bunyi' : 'Klik untuk menyalakan bunyi';
    }
    soundBtn.addEventListener('click', () => {
        store.set(KEY_SOUND, soundOn() ? 'off' : 'on');
        renderSoundBtn();
        renderStatus();
    });
    // "Tes" juga sekaligus membuka kunci audio browser dan meminta izin notifikasi desktop
    testBtn.addEventListener('click', () => {
        ensureAudio();
        requestDesktopPermission();
        setTimeout(() => { if (!chime()) renderStatus(); }, 80);
    });
    renderSoundBtn();

    // Tombol volume: tiap klik ganti Pelan -> Sedang -> Keras -> Pelan, lalu bunyikan contohnya
    const volumeBtn = document.getElementById('adminOrderVolumeBtn');
    function renderVolumeBtn() {
        volumeBtn.innerHTML = '<i class="bi bi-sliders"></i> Volume: ' + VOLUMES[volumeKey()].label;
    }
    volumeBtn.addEventListener('click', () => {
        const order = Object.keys(VOLUMES);
        store.set(KEY_VOLUME, order[(order.indexOf(volumeKey()) + 1) % order.length]);
        renderVolumeBtn();
        ensureAudio();
        setTimeout(() => { if (!chime(true)) renderStatus(); }, 80);
    });
    renderVolumeBtn();

    // ===== Notifikasi desktop (muncul walau tab admin sedang di belakang) =====
    function requestDesktopPermission() {
        try {
            if ('Notification' in window && Notification.permission === 'default') Notification.requestPermission();
        } catch (e) {}
    }
    function desktopNotify(title, body) {
        try {
            if ('Notification' in window && Notification.permission === 'granted') {
                const n = new Notification(title, { body, tag: 'blatik-order' });
                n.onclick = () => { window.focus(); window.location.href = ORDERS_URL; n.close(); };
            }
        } catch (e) {}
    }

    // ===== Pesan status =====
    let failedPolls = 0;
    const statusEl = document.getElementById('adminOrderStatus');
    function renderStatus() {
        let msg = null;
        if (failedPolls >= 3) {
            msg = 'Pemantauan pesanan terputus. Coba muat ulang halaman atau login ulang.';
        } else if (soundOn() && !(audioCtx && audioCtx.state === 'running')) {
            msg = 'Bunyi belum aktif: klik di sini sekali (atau tombol Tes).';
        }
        statusEl.textContent = msg || '';
        statusEl.classList.toggle('d-none', !msg);
    }
    statusEl.addEventListener('click', () => { ensureAudio(); requestDesktopPermission(); setTimeout(() => { chime(); renderStatus(); }, 80); });
    setInterval(renderStatus, 1000);

    // ===== Pesanan yang belum dilihat =====
    // Disimpan di localStorage (daftar id) supaya panel dan pengingat berlanjut saat admin pindah halaman.
    const readUnseen = () => {
        try { const u = JSON.parse(store.get(KEY_UNSEEN)); return u && Array.isArray(u.ids) ? u : { ids: [] }; }
        catch (e) { return { ids: [] }; }
    };
    const writeUnseen = (u) => store.set(KEY_UNSEEN, JSON.stringify(u));
    const clearUnseen = () => { if (readUnseen().ids.length) writeUnseen({ ids: [] }); renderPanel([]); };
    const onOrdersPage = () => window.location.pathname.replace(/\/+$/, '') === new URL(ORDERS_URL, window.location.origin).pathname.replace(/\/+$/, '');

    // ===== Panel notifikasi =====
    const PANEL_MAX = 5;
    const rupiah = (n) => 'Rp ' + Number(n || 0).toLocaleString('id-ID');
    const panel = document.getElementById('adminOrderPanel');
    const panelList = document.getElementById('adminOrderPanelList');
    const originalTitle = document.title;
    let titleChanged = false;

    function ago(iso) {
        const min = Math.max(0, Math.round((Date.now() - new Date(iso).getTime()) / 60000));
        if (!isFinite(min)) return '';
        if (min < 1) return 'baru saja';
        if (min < 60) return min + ' mnt lalu';
        return Math.floor(min / 60) + ' j lalu';
    }

    // Dipanggil tiap pemeriksaan dengan daftar pesanan terbaru. Yang ditampilkan hanya pesanan baru
    // yang belum dilihat DAN masih menunggu pembayaran (yang sudah ditangani otomatis hilang).
    function renderPanel(orders) {
        const unseenIds = new Set(readUnseen().ids);
        const items = orders
            .filter(o => unseenIds.has(Number(o.id)) && o.payment_status === 'pending')
            .sort((x, y) => Number(y.id) - Number(x.id));

        if (items.length === 0 || (onOrdersPage() && !document.hidden)) {
            panel.classList.add('d-none');
            if (titleChanged) { document.title = originalTitle; titleChanged = false; }
            return;
        }

        document.getElementById('adminOrderPanelTitle').textContent =
            items.length === 1 ? '1 pesanan baru belum dilihat' : items.length + ' pesanan baru belum dilihat';

        panelList.innerHTML = items.slice(0, PANEL_MAX).map(o => `
            <li class="list-group-item list-group-item-action p-0">
                <a href="${ORDERS_URL}" class="d-block text-decoration-none text-dark px-3 py-2" data-panel-order>
                    <div class="d-flex justify-content-between"><b>${esc(o.order_code)}</b><span class="small text-muted">${esc(ago(o.created_at))}</span></div>
                    <div class="small">${esc(o.user_name || o.user_email || '')} &middot; <b>${rupiah(o.total_amount)}</b></div>
                    <div class="small text-muted">${o.payment_method ? esc(o.payment_method) : 'Belum memilih metode bayar'}</div>
                </a>
            </li>`).join('') +
            (items.length > PANEL_MAX
                ? `<li class="list-group-item small text-muted text-center">+${items.length - PANEL_MAX} pesanan lainnya</li>`
                : '');

        panel.classList.remove('d-none');
        document.title = `(${items.length} baru) ` + originalTitle;
        titleChanged = true;
    }

    document.getElementById('adminOrderPanelClose').addEventListener('click', clearUnseen);
    document.getElementById('adminOrderPanelSeen').addEventListener('click', clearUnseen);
    document.getElementById('adminOrderPanelOpen').addEventListener('click', clearUnseen);
    panelList.addEventListener('click', (e) => { if (e.target.closest('[data-panel-order]')) clearUnseen(); });

    function notifyNewOrders(fresh) {
        if (soundOn()) chime(); // kalau browser belum mengizinkan bunyi, pesan kuning di bawah yang memberi tahu
        desktopNotify(
            fresh.length === 1 ? 'Pesanan baru: ' + fresh[0].order_code : fresh.length + ' pesanan baru',
            fresh.length === 1 ? rupiah(fresh[0].total_amount) : 'Klik untuk melihat daftar pesanan.'
        );
    }

    // ===== Pengingat bunyi =====
    function remindIfNeeded() {
        const u = readUnseen();
        if (!u.ids.length) return;
        if (onOrdersPage() && !document.hidden) { clearUnseen(); return; } // admin sudah melihat daftarnya
        if (!soundOn() || (u.reminded || 0) >= MAX_REMINDERS) return;
        if (Date.now() - (u.lastAt || 0) < REMIND_MS) return;

        u.reminded = (u.reminded || 0) + 1;
        u.lastAt = Date.now();
        writeUnseen(u);
        chime(true);
    }
    setInterval(remindIfNeeded, REMIND_TICK_MS);

    // Mengklik lonceng = sudah dilihat
    document.getElementById('adminOrderBellLink').addEventListener('click', clearUnseen);

    // ===== Lencana jumlah pesanan yang menunggu =====
    const countEl = document.getElementById('adminOrderBellCount');
    const sidebarLink = document.querySelector(`a.nav-link[href="${ORDERS_URL}"]`);
    let sidebarBadge = null;
    if (sidebarLink) {
        sidebarBadge = document.createElement('span');
        sidebarBadge.className = 'badge bg-danger ms-2 d-none';
        sidebarLink.appendChild(sidebarBadge);
    }
    function renderCounts(pendingCount) {
        countEl.textContent = pendingCount;
        if (sidebarBadge) {
            sidebarBadge.textContent = pendingCount;
            sidebarBadge.classList.toggle('d-none', pendingCount === 0);
        }
    }

    // ===== Segarkan otomatis + lingkaran hitung mundur (semua halaman admin) =====
    const KEY_AUTO = 'adminOrdersAutoRefresh';
    const IDLE_MS = 20000;  // admin harus diam selama ini sebelum halaman boleh dimuat ulang otomatis
    const GRACE_MS = 5000;  // hitung mundur minimal ini ditampilkan sebelum memuat ulang (sempat dibatalkan dengan menggerakkan mouse)
    const autoOn = () => store.get(KEY_AUTO) !== 'off';
    const signatureOf = (list) => list.map(o => `${o.id}:${o.payment_status}:${o.payment_method || ''}`).join('|');

    let baseline = null;   // keadaan pesanan saat halaman ini dibuka
    let changed = false;   // ada perubahan sejak halaman dibuka
    let changedAt = 0;     // kapan perubahan itu pertama terdeteksi
    let dirty = false;     // admin sudah mengubah isian form di halaman ini
    let lastActivity = Date.now();
    let nextPollAt = Date.now() + 1500;
    let polling = false;

    ['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart'].forEach(ev =>
        document.addEventListener(ev, () => { lastActivity = Date.now(); }, { passive: true }));

    // Mengetik/memilih sesuatu di form (kecuali kolom cari tabel) = jangan muat ulang, nanti isiannya hilang
    ['input', 'change'].forEach(ev => document.addEventListener(ev, (e) => {
        const t = e.target;
        if (!t || !t.matches || !t.matches('input, textarea, select')) return;
        if (t.closest('.gridjs-search') || t.closest('#adminOrderNotifier')) return;
        dirty = true;
    }));

    // Saat dialog cetak terbuka, halaman tidak boleh dimuat ulang otomatis
    let printing = false;
    window.addEventListener('beforeprint', () => { printing = true; });
    window.addEventListener('afterprint', () => { printing = false; });

    function busyReason() {
        if (printing) return 'sedang mencetak';
        if (dirty) return 'ada isian form yang sedang diubah';
        if ([...document.querySelectorAll('input.gridjs-input')].some(i => i.value.trim() !== '')) return 'kolom cari sedang terisi';
        if (document.querySelector('.swal2-container, .modal.show')) return 'ada popup yang terbuka';
        return null;
    }

    const autoBtn = document.getElementById('adminOrderAutoBtn');
    function renderAutoBtn() {
        autoBtn.innerHTML = autoOn()
            ? '<i class="bi bi-arrow-repeat"></i> Auto: ON'
            : '<i class="bi bi-pause-circle text-danger"></i> Auto: OFF';
        autoBtn.title = autoOn()
            ? 'Halaman dimuat ulang otomatis saat ada perubahan dan kamu sedang diam. Klik untuk mematikan.'
            : 'Muat ulang otomatis mati. Klik untuk menyalakan.';
    }
    autoBtn.addEventListener('click', () => { store.set(KEY_AUTO, autoOn() ? 'off' : 'on'); renderAutoBtn(); renderRing(); });
    renderAutoBtn();

    const ringBtn = document.getElementById('adminOrderRing');
    const ringArc = document.getElementById('adminOrderRingArc');
    const ringText = document.getElementById('adminOrderRingText');
    const RING_LEN = 2 * Math.PI * 15;
    function setRing(fraction, label, color, title) {
        ringArc.style.strokeDashoffset = String(RING_LEN * (1 - Math.min(1, Math.max(0, fraction))));
        ringArc.setAttribute('stroke', color);
        ringText.textContent = label;
        ringBtn.title = title;
    }
    // Tenggat muat ulang: admin harus diam IDLE_MS, dan hitung mundur tampil minimal GRACE_MS sejak perubahan terdeteksi
    function reloadCountdown(now) {
        const start = Math.max(lastActivity, changedAt);
        const deadline = Math.max(lastActivity + IDLE_MS, changedAt + GRACE_MS);
        return { left: Math.max(0, deadline - now), total: Math.max(1, deadline - start) };
    }

    function renderRing() {
        const now = Date.now();
        if (changed) {
            if (!autoOn()) {
                setRing(1, '!', '#fd7e14', 'Ada perubahan data. Klik untuk memuat ulang sekarang.');
                return;
            }
            const why = busyReason();
            if (why) {
                setRing(1, 'II', '#6c757d', 'Muat ulang otomatis ditunda: ' + why + '. Klik untuk memuat ulang sekarang.');
                return;
            }
            const { left, total } = reloadCountdown(now);
            const sec = Math.ceil(left / 1000);
            setRing(left / total, String(sec), '#198754',
                `Ada perubahan data. Dimuat ulang otomatis dalam ${sec} detik jika kamu tidak beraktivitas (gerak mouse mengulang hitungan). Klik untuk memuat ulang sekarang.`);
            return;
        }
        const left = Math.max(0, nextPollAt - now);
        const sec = Math.ceil(left / 1000);
        setRing(left / POLL_MS, String(sec), '#0d6efd', `Memeriksa pesanan baru dalam ${sec} detik. Klik untuk memeriksa sekarang.`);
    }

    ringBtn.addEventListener('click', () => {
        if (changed) { window.location.reload(); return; }
        nextPollAt = 0;
        tick();
    });

    // Satu detak per detik: menjalankan pemeriksaan ke server, memutuskan muat ulang, dan menggambar lingkaran
    function tick() {
        const now = Date.now();
        if (!polling && now >= nextPollAt) {
            polling = true;
            poll().finally(() => { polling = false; nextPollAt = Date.now() + POLL_MS; });
        }
        if (changed && autoOn() && !busyReason() && reloadCountdown(now).left <= 0) {
            window.location.reload();
            return;
        }
        renderRing();
    }

    // Dipakai halaman Pesanan: patokannya adalah daftar yang tampil di tabelnya, bukan pemeriksaan pertama
    window.adminAutoRefresh = {
        signatureOf,
        setBaseline(sig) { baseline = sig; changed = false; changedAt = 0; }
    };

    // ===== Pemantauan =====
    function handle(orders) {
        const pendingIds = new Set(orders.filter(o => o.payment_status === 'pending').map(o => Number(o.id)));
        renderCounts(pendingIds.size);

        const maxId = orders.reduce((m, o) => Math.max(m, Number(o.id) || 0), 0);
        const lastRaw = store.get(KEY_LAST);

        if (lastRaw === null) {
            store.set(KEY_LAST, String(maxId)); // pertama kali: jadikan patokan, jangan berbunyi untuk pesanan lama
        } else {
            const last = Number(lastRaw) || 0;
            const fresh = orders.filter(o => Number(o.id) > last);
            if (fresh.length) {
                store.set(KEY_LAST, String(Math.max(last, maxId)));
                notifyNewOrders(fresh);
                // Sedang membuka halaman Pesanan = langsung terlihat, tidak perlu panel/pengingat
                if (!(onOrdersPage() && !document.hidden)) {
                    const u = readUnseen();
                    writeUnseen({ ids: [...new Set([...u.ids, ...fresh.map(o => Number(o.id))])], reminded: 0, lastAt: Date.now() });
                }
            }
        }

        // Buang yang sudah ditangani (tidak pending lagi) dari daftar belum dilihat
        const u = readUnseen();
        const stillPending = u.ids.filter(id => pendingIds.has(id));
        if (stillPending.length !== u.ids.length) writeUnseen({ ...u, ids: stillPending });

        // Perubahan data pesanan (baru / status / metode bayar) sejak halaman ini dibuka
        const sig = signatureOf(orders);
        if (baseline === null) baseline = sig;
        else if (sig !== baseline && !changed) { changed = true; changedAt = Date.now(); }

        renderPanel(orders);
        window.dispatchEvent(new CustomEvent('admin:orders', { detail: { orders } }));
    }

    // Tetap memeriksa walau tab admin sedang di belakang (admin sering membuka tab lain). Browser mungkin
    // memperlambatnya jadi sekitar 1x/menit, dan bunyi tetap keluar karena audio sudah dibuka sebelumnya.
    async function poll() {
        try {
            const res = await fetch(DATA_URL, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            const data = await res.json();
            if (!Array.isArray(data.orders)) throw new Error('format data tidak dikenal');
            failedPolls = 0;
            handle(data.orders);
        } catch (e) {
            failedPolls++;
            console.warn('Gagal memeriksa pesanan baru:', e);
        }
        renderStatus();
    }

    setInterval(tick, 1000);
    tick();
    document.addEventListener('visibilitychange', () => { if (!document.hidden) { nextPollAt = 0; tick(); } });
})();
</script>