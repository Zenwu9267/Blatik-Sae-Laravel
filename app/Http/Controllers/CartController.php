<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\BlatikSaeApi;
use Illuminate\Support\Facades\Session;

class CartController extends Controller
{
    protected $api;

    public function __construct(BlatikSaeApi $api)
    {
        $this->api = $api;
    }

    public function index(Request $request)
    {
        $user = Session::get('user');
        if (!$user) {
            return redirect()->route('login.page')->with('error', 'Silakan login terlebih dahulu.');
        }

        $response = $this->api->getCart($user['id']);

        $cartItems = [];
        $total = 0;

        if (isset($response['data'])) {
            $cartItems = $response['data']['items'];
            $total = $response['data']['total_amount'];
        }

        // Fetch order history with details
        $orderHistory = [];
        $orderHistoryResponse = $this->api->getOrderHistory($user['id']);
        if (isset($orderHistoryResponse['data'])) {
            $orders = $orderHistoryResponse['data'];

            // Item pesanan sudah ikut dikirim Node dalam satu respons (1 request, bukan 1 + N).
            // Dulu di sini ada getOrderDetails() per pesanan, padahal yang tampil cuma 5 per halaman.
            foreach ($orders as &$order) {
                $order['items'] = $order['items'] ?? [];
                $order['items_summary'] = $order['items_summary'] ?? '-';
            }
            unset($order);

            $orderHistory = $orders;
        }

        // Pagination for order history
        $perPage = 5;
        $page = $request->input('page', 1);
        $totalOrders = count($orderHistory);
        $totalPages = ceil($totalOrders / $perPage);
        $offset = ($page - 1) * $perPage;
        $paginatedOrders = array_slice($orderHistory, $offset, $perPage);

        return view('components.user-cart', [
            'title' => 'Keranjang Belanja',
            'cartItems' => $cartItems,
            'total' => $total,
            'orderHistory' => $paginatedOrders,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'totalOrders' => $totalOrders
        ]);
    }

    // Pesan ulang dari pesanan yang gagal/dibatalkan: barang yang sama dimasukkan lagi ke keranjang,
    // dibatasi stok yang tersedia saat ini. Pelanggan lalu tinggal menekan Checkout.
    public function reorder(Request $request, $orderCode)
    {
        $user = Session::get('user');
        if (!$user) {
            return redirect()->route('login.page')->with('error', 'Silakan login terlebih dahulu.');
        }

        // Riwayat hanya berisi pesanan milik user yang login, jadi kode pesanan orang lain tidak akan ketemu
        $history = $this->api->getOrderHistory($user['id']);
        $order = collect($history['data'] ?? [])->firstWhere('order_code', $orderCode);

        if (!$order) {
            return redirect()->route('user.cart')->with('error', 'Pesanan tidak ditemukan.');
        }

        if (!in_array($order['payment_status'] ?? null, ['failed', 'cancelled'], true)) {
            return redirect()->route('user.cart')->with('error', 'Hanya pesanan yang gagal atau dibatalkan yang bisa dipesan ulang.');
        }

        // Jumlah yang sudah ada di keranjang ikut dihitung supaya total tidak melebihi stok
        $inCart = [];
        $cart = $this->api->getCart($user['id']);
        foreach (($cart['data']['items'] ?? []) as $cartItem) {
            $inCart[$cartItem['product_id']] = (int) $cartItem['quantity'];
        }

        $added = 0;
        $notes = [];

        foreach (($order['items'] ?? []) as $item) {
            $name = $item['product_name'] ?? 'Produk';

            try {
                $product = $this->api->getProductById($item['product_id'])['data'] ?? null;

                if (!$product) {
                    $notes[] = "{$name} sudah tidak tersedia";
                    continue;
                }

                $available = (int) ($product['available'] ?? $product['stock'] ?? 0);
                $room = $available - ($inCart[$item['product_id']] ?? 0);
                $qty = min((int) $item['quantity'], $room);

                if ($qty <= 0) {
                    $notes[] = "{$name} stoknya sedang habis atau sudah penuh di keranjang";
                    continue;
                }

                // requestPost melempar exception kalau server menolak
                $this->api->addToCart($user['id'], $item['product_id'], $qty);
                $added++;

                if ($qty < (int) $item['quantity']) {
                    $notes[] = "{$name} dikurangi jadi {$qty} (stok tersisa)";
                }
            } catch (\Exception $e) {
                $notes[] = "{$name} gagal dimasukkan ke keranjang";
            }
        }

        if ($added === 0) {
            return redirect()->route('user.cart')
                ->with('error', 'Barang pada pesanan ini belum bisa dipesan ulang. ' . implode('; ', $notes) . '.');
        }

        $message = "{$added} produk dari pesanan {$orderCode} sudah dimasukkan ke keranjang. Silakan checkout lagi.";
        if ($notes) {
            $message .= ' Catatan: ' . implode('; ', $notes) . '.';
        }

        return redirect()->route('user.cart')->with('success', $message);
    }

    public function store(Request $request)
    {
        $user = Session::get('user');
        if (!$user) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Silakan login terlebih dahulu.'], 401);
            }
            return redirect()->route('login.page')->with('error', 'Silakan login untuk menambahkan ke keranjang.');
        }

        $productId = $request->input('product_id');
        $quantity = $request->input('quantity', 1);

        try {
            $response = $this->api->addToCart($user['id'], $productId, $quantity);
        } catch (\Exception $e) {
            // Misalnya melewati batas stok: tampilkan pesan dari API apa adanya
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 400);
            }
            return redirect()->back()->with('error', $e->getMessage());
        }

        if (isset($response['message'])) {
            if ($request->expectsJson()) {
                return response()->json(['success' => true, 'message' => 'Produk berhasil ditambahkan ke keranjang']);
            }
            return redirect()->back()->with('success', 'Produk berhasil ditambahkan ke keranjang.');
        }

        if ($request->expectsJson()) {
            return response()->json(['success' => false, 'message' => 'Gagal menambahkan produk ke keranjang'], 400);
        }
        return redirect()->back()->with('error', 'Gagal menambahkan produk ke keranjang.');
    }

    public function update(Request $request, $itemId)
    {
        $quantity = $request->input('quantity');

        $response = $this->api->updateCartItem($itemId, $quantity);

        // Ditolak API karena melebihi stok (API mengirim error + max)
        if (!empty($response['error'])) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $response['message'] ?? 'Jumlah melebihi stok yang tersedia',
                    'max' => $response['max'] ?? null,
                ], 422);
            }
            return redirect()->route('user.cart')->with('error', $response['message'] ?? 'Jumlah melebihi stok yang tersedia.');
        }

        if (isset($response['message'])) {
            if ($request->expectsJson()) {
                return response()->json(['success' => true, 'message' => 'Keranjang berhasil diperbarui']);
            }
            return redirect()->route('user.cart')->with('success', 'Keranjang berhasil diperbarui.');
        }

        if ($request->expectsJson()) {
            return response()->json(['success' => false, 'message' => 'Gagal memperbarui keranjang'], 400);
        }
        return redirect()->route('user.cart')->with('error', 'Gagal memperbarui keranjang.');
    }

    public function destroy(Request $request, $itemId)
    {
        $response = $this->api->removeCartItem($itemId);

        if (isset($response['message'])) {
            if ($request->expectsJson()) {
                return response()->json(['success' => true, 'message' => 'Produk dihapus dari keranjang']);
            }
            return redirect()->route('user.cart')->with('success', 'Produk dihapus dari keranjang.');
        }

        if ($request->expectsJson()) {
            return response()->json(['success' => false, 'message' => 'Gagal menghapus produk'], 400);
        }
        return redirect()->route('user.cart')->with('error', 'Gagal menghapus produk dari keranjang.');
    }

    public function checkout()
    {
        $user = Session::get('user');
        if (!$user) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        // Get current cart items
        $cartResponse = $this->api->getCart($user['id']);
        
        if (!isset($cartResponse['data']) || empty($cartResponse['data']['items'])) {
             return response()->json(['error' => 'Cart is empty'], 400);
        }

        $items = [];
        foreach ($cartResponse['data']['items'] as $item) {
            $items[] = [
                'productId' => $item['product_id'],
                'quantity' => $item['quantity']
            ];
        }

        try {
            $transactionResponse = $this->api->createTransaction($user['id'], $items);

            if (isset($transactionResponse['token'])) {
                // Kosongkan keranjang begitu pesanan berhasil dibuat
                // (barang sudah "dipindahkan" jadi pesanan, bukan lagi isi keranjang)
                $this->api->clearCart($user['id']);

                return response()->json([
                    'token' => $transactionResponse['token'],
                    'redirect_url' => $transactionResponse['redirect_url'],
                    'order_code' => $transactionResponse['order_code']
                ]);
            }

            return response()->json(['error' => 'Gagal membuat transaksi'], 500);
        } catch (\Exception $e) {
            // Menangkap pesan dari API, misalnya "Stok produk ... tidak mencukupi..."
            // supaya ditampilkan rapi ke user, bukan bikin Laravel crash 500 mentah
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }
}