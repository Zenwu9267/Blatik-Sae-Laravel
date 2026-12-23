@props(['title'])
<!DOCTYPE html>
<html lang="id" translate="no">

<head>
    <meta name="google" content="notranslate">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title> {{ $title }} - Blatik Sae Jogja</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    {{-- <title> - Blatik Sae Jogja</title> --}}
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])

    <!-- SweetAlert2 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    @stack('styles')
</head>

<body class="d-flex flex-column min-vh-100 max-vw-100">
    <x-user-navbar></x-user-navbar>
    <div class="pt-4 mt-5">
        {{ $slot }}
    </div>
    <x-user-footer></x-user-footer>
    <script>
        // Kalau server menjawab logout=true (akun dinonaktifkan/dihapus admin atau sesi habis),
        // tampilkan pesan lalu arahkan ke login. Berlaku untuk SEMUA fetch di halaman user
        // (tambah keranjang, checkout, cek status, dll.). Promise sengaja tidak diselesaikan
        // supaya kode halaman tidak menimpa pesan ini dengan "Gagal"/"Terjadi kesalahan".
        (function () {
            const originalFetch = window.fetch;
            let handled = false;

            window.fetch = async function (...args) {
                const response = await originalFetch.apply(this, args);

                if ((response.status === 401 || response.status === 403) && !handled) {
                    try {
                        const data = await response.clone().json();
                        if (data && data.logout) {
                            handled = true;
                            const goLogin = () => { window.location.href = data.redirect || '/login'; };
                            if (window.Swal) {
                                Swal.fire({
                                    icon: 'warning',
                                    title: 'Akun Tidak Aktif',
                                    text: data.message,
                                    confirmButtonText: 'OK',
                                    allowOutsideClick: false
                                }).then(goLogin);
                            } else {
                                alert(data.message);
                                goLogin();
                            }
                            return new Promise(() => {});
                        }
                    } catch (e) { /* bukan JSON: abaikan */ }
                }

                return response;
            };
        })();

        @if(session('access_token'))
        // Pengguna yang sedang login dicek tiap 60 detik dan saat tab kembali dibuka, supaya
        // akun yang baru dinonaktifkan/dihapus admin langsung dikeluarkan walau hanya melihat-lihat.
        (function () {
            const url = @json(route('session.check'));
            const check = () => {
                if (document.visibilityState !== 'visible') return;
                fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
                    .catch(() => {});
            };
            setTimeout(check, 3000);
            setInterval(check, 60000);
            document.addEventListener('visibilitychange', check);
        })();
        @endif
    </script>
    @stack('scripts')
</body>

</html>