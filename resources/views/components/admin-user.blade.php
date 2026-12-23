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

    .badge-role {
        font-size: 0.7rem;
    }
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const usersData = @json($users ?? []);
    
    // Check if data exists and is array
    if (!Array.isArray(usersData)) {
        console.error('Users data is not an array:', usersData);
        return;
    }

    new gridjs.Grid({
        columns: [
            "No",
            "Nama",
            "Email",
            "Role",
            "Telepon",
            {
                name: "Status",
                formatter: (cell) => gridjs.html(cell === 0
                    ? '<span class="badge bg-secondary">Nonaktif</span>'
                    : '<span class="badge bg-success">Aktif</span>')
            },
            {
                name: "Aksi",
                formatter: (cell, row) => {
                    const realId = row.cells[6].data;
                    const userRole = row.cells[3].data;
                    const isActive = row.cells[5].data !== 0;

                    // Admin tidak boleh dinonaktifkan / dihapus
                    const toggleBtn = userRole !== 'admin' ? (isActive ? `
                        <button type="button" class="btn btn-secondary btn-sm toggle-user-btn" data-user-id="${realId}" data-active="0" title="Nonaktifkan akun">
                            <i class="bi bi-person-x"></i>
                        </button>
                    ` : `
                        <button type="button" class="btn btn-success btn-sm toggle-user-btn" data-user-id="${realId}" data-active="1" title="Aktifkan akun">
                            <i class="bi bi-person-check"></i>
                        </button>
                    `) : '';

                    const deleteBtn = userRole !== 'admin' ? `
                        <button type="button" class="btn btn-danger btn-sm delete-user-btn" data-user-id="${realId}" title="Hapus permanen (hanya jika belum punya pesanan)">
                            <i class="bi bi-trash"></i>
                        </button>
                    ` : '';

                    return gridjs.html(`
                        <div class="action-buttons d-flex gap-2">
                            <a href="/admin/users/edit/${realId}" class="btn btn-warning btn-sm">
                                <i class="bi bi-pencil-square"></i>
                            </a>
                            ${toggleBtn}
                            ${deleteBtn}
                        </div>
                    `);
                }
            }
        ],

        sort: {
            multiColumn: false
        },

        data: usersData.map((user, index) => [
            index + 1,
            user.name,
            user.email,
            user.role,
            user.phone ?? '-',
            Number(user.is_active) === 0 ? 0 : 1,
            user.id
        ]),

        language: {
    search: {
        placeholder: 'Cari...'
    },
    pagination: {
        previous: 'Sebelumnya',
        next: 'Berikutnya',
        showing: 'Menampilkan',
        results: () => 'data',
        of: 'dari',
        navigate: (page, pages) => `Halaman ${page} dari ${pages}`
    },
    loading: 'Memuat...',
    noRecordsFound: 'Data tidak ditemukan',
    error: 'Terjadi kesalahan'
},

        pagination: { enabled: true, limit: 10 },
        search: true,
    }).render(document.getElementById("userTable"));

    // Nonaktifkan / aktifkan akun (data & pesanan tetap ada)
    document.addEventListener('click', function(e) {
        const toggleBtn = e.target && e.target.closest('.toggle-user-btn');
        if (!toggleBtn) return;

        const userId = toggleBtn.getAttribute('data-user-id');
        const makeActive = toggleBtn.getAttribute('data-active') === '1';

        Swal.fire({
            title: makeActive ? 'Aktifkan akun?' : 'Nonaktifkan akun?',
            text: makeActive
                ? 'Pelanggan ini bisa login kembali.'
                : 'Pelanggan ini tidak bisa login. Pesanan dan pendapatan tetap tersimpan.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: makeActive ? 'Ya, aktifkan' : 'Ya, nonaktifkan',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (!result.isConfirmed) return;

            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '/admin/users/status';
            form.innerHTML = `
                <input type="hidden" name="_token" value="{{ csrf_token() }}">
                <input type="hidden" name="_method" value="PUT">
                <input type="hidden" name="userId" value="${userId}">
                <input type="hidden" name="isActive" value="${makeActive ? 1 : 0}">
            `;
            document.body.appendChild(form);
            form.submit();
        });
    });

    // Handle delete with SweetAlert
    document.addEventListener('click', function(e) {
        if (e.target && e.target.closest('.delete-user-btn')) {
            const btn = e.target.closest('.delete-user-btn');
            const userId = btn.getAttribute('data-user-id');
            
            Swal.fire({
                title: 'Hapus User?',
                text: 'Hapus permanen. Hanya bisa kalau pelanggan belum pernah memesan; kalau sudah, gunakan tombol Nonaktifkan.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Ya, Hapus!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Create form and submit
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = '/admin/users/delete';
                    
                    const csrfInput = document.createElement('input');
                    csrfInput.type = 'hidden';
                    csrfInput.name = '_token';
                    csrfInput.value = '{{ csrf_token() }}';
                    
                    const methodInput = document.createElement('input');
                    methodInput.type = 'hidden';
                    methodInput.name = '_method';
                    methodInput.value = 'DELETE';
                    
                    const userIdInput = document.createElement('input');
                    userIdInput.type = 'hidden';
                    userIdInput.name = 'userId';
                    userIdInput.value = userId;
                    
                    form.appendChild(csrfInput);
                    form.appendChild(methodInput);
                    form.appendChild(userIdInput);
                    document.body.appendChild(form);
                    form.submit();
                }
            });
        }
    });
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

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="section-title"><i class="bi bi-people-fill"></i> Daftar Pelanggan</h3>
    </div>

    <div id="userTable"></div>

</div>
</x-admin-layout>