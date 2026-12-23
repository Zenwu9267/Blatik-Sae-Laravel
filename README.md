# Blatik-Sae-Laravel

Tampilan web toko batik **Blatik Sae**, dibuat dengan Laravel. Pelanggan bisa melihat produk, memakai keranjang, dan membayar. Admin punya panel untuk mengelola toko.

> Web ini **tidak bisa jalan sendiri**. Data tokonya diambil dari backend di repo [Blatik-Sae-Node](https://github.com/Zenwu9267/Blatik-Sae-Node). Jalankan backend itu dulu.

## Apa saja yang bisa dilakukan

**Pelanggan**
- Daftar, login, dan edit profil
- Melihat daftar dan detail produk
- Keranjang belanja dan pembayaran lewat Midtrans
- Melihat, membatalkan, dan memesan ulang pesanan

**Admin**
- Dashboard dan produk terlaris
- Mengelola produk dan kategori (termasuk unggah gambar)
- Mengelola pengguna dan pesanan
- Mengunduh laporan penjualan dalam bentuk PDF dan Excel

## Yang perlu dipasang dulu

1. **PHP 8.2 atau lebih baru** dan **Composer** (paling mudah lewat XAMPP atau Laragon)
2. **Node.js 20.19 atau lebih baru** ([nodejs.org](https://nodejs.org))
3. **Backend [Blatik-Sae-Node](https://github.com/Zenwu9267/Blatik-Sae-Node)** yang sudah berjalan
4. Client key dari **Midtrans Sandbox** (sama dengan yang dipakai backend)

## Cara menjalankan

**1. Unduh proyek**
```bash
git clone https://github.com/Zenwu9267/Blatik-Sae-Laravel.git
cd Blatik-Sae-Laravel
```

**2. Pasang dependensi**
```bash
composer install
npm install
```

**3. Buat file `.env` dan kunci aplikasi**
```bash
cp .env.example .env
php artisan key:generate
```
Di CMD Windows, ganti perintah pertama dengan `copy .env.example .env`.

**4. Isi file `.env`** (lihat tabel di bawah)

**5. Siapkan tabel bawaan Laravel** (untuk menyimpan sesi login)
```bash
php artisan migrate
```
Kalau ditanya apakah mau membuat file `database.sqlite`, jawab `yes`.

**6. Hubungkan folder gambar**
```bash
php artisan storage:link
```

**7. Jalankan.** Buka **dua terminal**, satu untuk tiap perintah:
```bash
php artisan serve
```
```bash
npm run dev
```

**8. Buka** `http://127.0.0.1:8000` di browser.

## Isi file `.env`

Cukup ubah empat baris ini. Sisanya sudah punya nilai bawaan.

| Nama | Diisi dengan |
|---|---|
| `APP_URL` | `http://127.0.0.1:8000` |
| `BLATIK_SAE_API_URL` | `http://localhost:5000/blatik-sae-node` (alamat backend, tanpa garis miring di akhir) |
| `UPLOAD_URL` | `http://127.0.0.1:8000/storage/` (**wajib** berakhiran `/`) |
| `MIDTRANS_CLIENT_KEY` | Client key dari Midtrans Sandbox (awalan `SB-Mid-client-`) |

> **Penting:** jangan pernah mengunggah file `.env` ke GitHub. Yang boleh diunggah hanya `.env.example`.

## Membuat akun admin pertama

1. Buka halaman daftar (`/register`) dan buat akun biasa.
2. Di database MySQL **backend**, buka tabel `users` dan ubah kolom `role` akun itu menjadi `admin`.
3. Logout, login lagi, lalu buka `/admin/dashboard`.

## Hal yang perlu diketahui

- **Backend harus menyala lebih dulu.** Kalau tidak, web menampilkan pesan kesalahan server.
- **Gambar produk tidak ikut di GitHub.** Setelah mengunduh proyek di komputer baru, gambar harus diunggah ulang lewat panel admin.
- **Jangan jalankan `php artisan config:cache`.** Beberapa halaman membaca `.env` secara langsung, dan perintah itu membuatnya kosong.
- **Pembayaran masih mode uji coba (sandbox).** Uang tidak sungguhan.

## Masalah yang sering muncul

| Gejala | Penyebab dan solusi |
|---|---|
| Halaman menampilkan "kesalahan server" | Backend belum menyala, atau `BLATIK_SAE_API_URL` salah |
| Gambar produk tidak muncul | `php artisan storage:link` belum dijalankan, atau `UPLOAD_URL` tidak berakhiran `/` |
| Tampilan berantakan (tanpa warna dan gaya) | `npm run dev` belum berjalan |
| Tombol bayar tidak membuka jendela Midtrans | `MIDTRANS_CLIENT_KEY` kosong, atau bukan pasangan dari server key backend |

## Repo pasangan

- Backend API: [Blatik-Sae-Node](https://github.com/Zenwu9267/Blatik-Sae-Node)
