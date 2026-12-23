<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class BlatikSaeApi
{
    protected $baseUrl;

    public function __construct()
    {
        $this->baseUrl = rtrim(env('BLATIK_SAE_API_URL', 'http://localhost:5000/blatik-sae-node'), '/');
    }

    /* ============================================================
     *  BASIC REQUEST HELPERS
     * ============================================================ */

    // Ambil token dari session pengguna yang sedang login.
    // Dipakai otomatis oleh semua method yang butuh autentikasi ke API Node,
    // supaya endpoint yang sensitif (tambah/ubah/hapus data) tidak bisa
    // dipanggil tanpa login sekalipun langsung ke Node, bukan lewat Laravel.
    private function token()
    {
        return session('access_token');
    }

    private function requestGet($endpoint, $token = null)
    {
        $url = "{$this->baseUrl}{$endpoint}";

        $response = $token
            ? Http::withToken($token)->get($url)
            : Http::get($url);

        return $response->json();
    }

    private function requestPost($endpoint, $data = [], $token = null)
    {
        $url = "{$this->baseUrl}{$endpoint}";

        $response = $token
            ? Http::withToken($token)->post($url, $data)
            : Http::post($url, $data);

        if ($response->failed()) {
            throw new \Exception(
                $response->json()['message'] ?? 'Terjadi kesalahan pada server.'
            );
        }

        return $response->json();
    }

    private function requestPut($endpoint, $data = [], $token = null)
    {
        $url = "{$this->baseUrl}{$endpoint}";

        $response = $token
            ? Http::withToken($token)->put($url, $data)
            : Http::put($url, $data);

        return $response->json();
    }

    private function requestDelete($endpoint, $data = [], $token = null)
    {
        $url = "{$this->baseUrl}{$endpoint}";

        $response = $token
            ? Http::withToken($token)->delete($url, $data)
            : Http::delete($url, $data);

        if ($response->failed()) {
            throw new \Exception(
                $response->json()['message'] ?? 'Terjadi kesalahan pada server.'
            );
        }

        return $response->json();
    }

    /* ============================================================
     *  AUTH -- tetap publik, tidak butuh token (justru di sinilah token didapat)
     * ============================================================ */

    public function login($email, $password)
    {
        return $this->requestPost("/auth/login", [
            'email' => $email,
            'password' => $password
        ]);
    }

    public function register($name, $email, $password, $phone = null, $address = null)
    {
        return $this->requestPost("/auth/register", [
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'phone' => $phone,
            'address' => $address,
        ]);
    }

    public function getUser($token)
    {
        return $this->requestGet("/user", $token);
    }

    public function refreshToken($refreshToken)
    {
        return $this->requestPost("/refresh", [
            'token' => $refreshToken
        ]);
    }

    /* ============================================================
     *  PRODUCT
     *  Baca (lihat katalog) tetap publik, tulis (tambah/ubah/hapus) butuh token admin
     * ============================================================ */

    public function getProducts($page = 1, $limit = 1000)
    {
        return $this->requestGet("/product/display_product?page={$page}&limit={$limit}");
    }

    public function getProductById($id)
    {
        return $this->requestGet("/product/get_product?productId={$id}");
    }

    public function addProduct($data)
    {
        return $this->requestPost("/product/add_product", $data, $this->token());
    }

    public function updateProduct($id, $data)
    {
        return $this->requestPost("/product/update_product", array_merge([
            'productId' => $id
        ], $data), $this->token());
    }

    public function deleteProduct($id)
    {
        return $this->requestDelete("/product/remove_product", [
            'productId' => $id
        ], $this->token());
    }
    public function getFeaturedProducts($limit = 8)
    {
        return $this->requestGet("/product/display_product?page=1&limit={$limit}");
    }

    /* ============================================================
     *  CATEGORY
     *  Baca tetap publik, tulis butuh token admin
     * ============================================================ */

    public function addCategory($data)
    {
        return $this->requestPost("/category/create_category", $data, $this->token());
    }

    public function getCategories()
    {
        return $this->requestGet("/category/list_categories");
    }
    public function getCategoryById($id)
    {
        return $this->requestGet("/category/get_category?categoryId={$id}");
    }

    public function updateCategory($data)
    {
        return $this->requestPost("/category/update_category", $data, $this->token());
    }

    public function deleteCategory($id)
    {
        return $this->requestDelete("/category/remove_category", [
            'categoryId' => $id
        ], $this->token());
    }

    /* ============================================================
     *  CART -- semuanya milik user yang sedang login, wajib token
     * ============================================================ */

    public function addToCart($userId, $productId, $quantity)
    {
        return $this->requestPost("/cart/add", [
            'userId' => $userId,
            'productId' => $productId,
            'quantity' => $quantity
        ], $this->token());
    }

    public function getCart($userId)
    {
        return $this->requestGet("/cart?userId={$userId}", $this->token());
    }

    public function updateCartItem($itemId, $quantity)
    {
        return $this->requestPut("/cart/update", [
            'itemId' => $itemId,
            'quantity' => $quantity
        ], $this->token());
    }

    public function removeCartItem($itemId)
    {
        return $this->requestDelete("/cart/remove", [
            'itemId' => $itemId
        ], $this->token());
    }

    public function clearCart($userId)
    {
        // Get all cart items first
        $cartResponse = $this->getCart($userId);

        if (isset($cartResponse['data']['items']) && is_array($cartResponse['data']['items'])) {
            // Delete each item
            foreach ($cartResponse['data']['items'] as $item) {
                $this->removeCartItem($item['id']);
            }
            return ['success' => true, 'message' => 'Cart cleared'];
        }

        return ['success' => false, 'message' => 'No items to clear'];
    }

    /* ============================================================
     *  TRANSACTION (MIDTRANS) -- pembuatan transaksi wajib token user
     * ============================================================ */

    public function createTransaction($userId, $items)
    {
        return $this->requestPost("/transaction/create", [
            'userId' => $userId,
            'items' => $items
        ], $this->token());
    }

    /* ============================================================
     *  ORDERS -- semuanya wajib token (riwayat milik user, kelola milik admin)
     * ============================================================ */

    public function getOrderHistory($userId)
    {
        return $this->requestGet("/order/history?userId={$userId}", $this->token());
    }

    public function getOrderDetails($orderCode)
    {
        return $this->requestGet("/order/details?orderCode={$orderCode}", $this->token());
    }

    public function getAllOrders()
    {
        return $this->requestGet("/order/list", $this->token());
    }

    public function getSalesReport($start, $end)
    {
        return $this->requestGet("/order/report?start={$start}&end={$end}", $this->token());
    }

    public function updateOrderStatus($orderId, $paymentStatus)
    {
        return $this->requestPut("/order/update-status", [
            'orderId' => $orderId,
            'paymentStatus' => $paymentStatus
        ], $this->token());
    }

    public function updateShippingStatus($orderId, $shippingStatus)
    {
        return $this->requestPut("/order/update-shipping-status", [
            'orderId' => $orderId,
            'shippingStatus' => $shippingStatus
        ], $this->token());
    }

    // Pelanggan membatalkan pesanannya sendiri (hanya bisa kalau masih 'pending').
    // Tidak melempar exception: mengembalikan success + pesan dari Node,
    // supaya alasan penolakan (mis. "sudah dibayar") bisa ditampilkan ke pelanggan.
    public function cancelOrder($orderId)
    {
        $response = Http::withToken($this->token())
            ->put("{$this->baseUrl}/order/cancel", ['orderId' => $orderId]);

        return [
            'success' => $response->successful(),
            'message' => $response->json()['message'] ?? 'Terjadi kesalahan pada server.',
        ];
    }

    // "Cek Status" pelanggan: Node sendiri yang bertanya ke Midtrans lalu memperbarui
    // status pesanan. Laravel TIDAK lagi menentukan status (endpoint update-status
    // sekarang khusus admin), jadi pelanggan tidak bisa menandai dirinya lunas.
    public function syncPaymentStatus($orderCode)
    {
        try {
            $response = Http::withToken($this->token())
                ->post("{$this->baseUrl}/transaction/check-status", ['orderCode' => $orderCode]);

            return [
                'success' => $response->successful(),
                'status_code' => $response->status(),
                'message' => $response->json()['message'] ?? null,
                'data' => $response->json(),
            ];
        } catch (\Exception $e) {
            return ['success' => false, 'status_code' => 503, 'message' => 'Tidak dapat terhubung ke server. Coba lagi.', 'data' => null];
        }
    }

    public function deleteOrder($orderId)
    {
        return $this->requestDelete("/order/delete", [
            'orderId' => $orderId
        ], $this->token());
    }

    /* ============================================================
     *  USERS (ADMIN) -- semuanya wajib token admin
     * ============================================================ */

    public function getAllUsers()
    {
        return $this->requestGet("/user/list", $this->token());
    }

    public function getUserById($userId)
    {
        return $this->requestGet("/user/get?userId={$userId}", $this->token());
    }

    public function updateUser($userId, $data)
    {
        return $this->requestPut("/user/update", array_merge([
            'userId' => $userId
        ], $data), $this->token());
    }

    // Aktifkan / nonaktifkan akun pelanggan (soft delete). Melaporkan sukses/gagal + pesan Node.
    public function setUserActive($userId, $isActive)
    {
        try {
            $response = Http::withToken($this->token())->put("{$this->baseUrl}/user/status", [
                'userId' => $userId,
                'isActive' => $isActive ? 1 : 0,
            ]);

            return [
                'success' => $response->successful(),
                'message' => $response->json()['message'] ?? 'Terjadi kesalahan pada server.',
            ];
        } catch (\Exception $e) {
            return ['success' => false, 'message' => 'Tidak dapat terhubung ke server. Coba lagi.'];
        }
    }

    public function deleteUser($userId)
    {
        return $this->requestDelete("/user/delete", [
            'userId' => $userId
        ], $this->token());
    }

    // Versi yang melaporkan sukses/gagal + pesan dari Node (tidak melempar exception).
    // Dipakai halaman profil & edit user admin supaya error seperti "Email sudah
    // digunakan" benar-benar sampai ke pengguna, bukan dianggap berhasil.
    public function updateUserWithStatus($userId, $data)
    {
        try {
            $response = Http::withToken($this->token())
                ->put("{$this->baseUrl}/user/update", array_merge(['userId' => $userId], $data));

            return [
                'success' => $response->successful(),
                'message' => $response->json()['message'] ?? 'Terjadi kesalahan pada server.',
            ];
        } catch (\Exception $e) {
            return ['success' => false, 'message' => 'Tidak dapat terhubung ke server. Coba lagi.'];
        }
    }

    public function changePasswordWithStatus($userId, $currentPassword, $newPassword)
    {
        try {
            $response = Http::withToken($this->token())->put("{$this->baseUrl}/user/change-password", [
                'userId' => $userId,
                'currentPassword' => $currentPassword,
                'newPassword' => $newPassword,
            ]);

            return [
                'success' => $response->successful(),
                'message' => $response->json()['message'] ?? 'Terjadi kesalahan pada server.',
            ];
        } catch (\Exception $e) {
            return ['success' => false, 'message' => 'Tidak dapat terhubung ke server. Coba lagi.'];
        }
    }

    public function changePassword($userId, $currentPassword, $newPassword)
    {
        return $this->requestPut("/user/change-password", [
            'userId' => $userId,
            'currentPassword' => $currentPassword,
            'newPassword' => $newPassword
        ], $this->token());
    }

    /* ============================================================
     *  DASHBOARD -- wajib token admin
     * ============================================================ */

    public function getDashboardStats($year, $month = null)
    {
        $query = "year={$year}";
        if (!is_null($month)) {
            $query .= "&month={$month}";
        }
        return $this->requestGet("/dashboard/stats?{$query}", $this->token());
    }
}