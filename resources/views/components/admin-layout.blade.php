<!DOCTYPE html>
<html lang="id" translate="no">

<head>
    <meta name="google" content="notranslate">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('imports')

    <!-- SweetAlert2 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">

    @stack('styles')
</head>

<body class="bg-light d-flex flex-column min-vh-100">
    <x-admin-navbar />
    <x-admin-sidebar />


    <main class="container py-4">
        {{ $slot }}
    </main>


    <x-admin-footer />

    <!-- SweetAlert2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
     
     <!-- Chart JS -->
      <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    {{-- Lonceng + notifikasi pesanan baru di semua halaman admin --}}
    <x-admin-order-notifier />

    @stack('scripts')


    @if(session('success'))
    <script>
        Swal.fire({
            icon: 'success',
            title: 'Berhasil',
            text: '{{ session("success") }}',
            confirmButtonText: 'OK'
        });
    </script>
    @endif

    @if(session('error'))
    <script>
        Swal.fire({
            icon: 'error',
            title: 'Gagal',
            text: '{{ session("error") }}',
            confirmButtonText: 'OK'
        });
    </script>
    @endif

</body>

</html>