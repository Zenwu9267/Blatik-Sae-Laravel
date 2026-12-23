<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class ProductController extends Controller
{
    public function index(Request $request){
        $page = $request->query('page');
        $limit = $request->query('limit', 8);
        $search = $request->query('search', '');

        $apiUrl = env('BLATIK_SAE_API_URL').'/product/display_product';

        try {
            $response = Http::get($apiUrl, [
                'page' => $page,
                'limit' => $limit,
                'search' => $search,
            ]);

            if ($response->failed()) {
                return view('components.user-product', [
                    'title' => 'Product',
                    'products' => collect([]),
                    'search' => $search,
                    'pagination' => [
                        'current_page' => 1,
                        'total_page' => 1
                    ],
                    'error' => 'Gagal memuat data produk dari server'
                ]);
            }

            $data = $response->json();

            return view('components.user-product', [
                    'title' => 'Product',
                    'products' => collect($data['products']),
                    'search' => $search,
                    'pagination' => [
                        'current_page' => $data['current_page'],
                        'total_pages' => $data['total_pages'],
                        'total_items' => $data['total_items'],
                        'per_page' => $data['per_page']
                    ],
                    'error' => null
            ]);
        } catch (\Throwable $e) {
            return view('components.user-product', [
                'title' => 'Product',
                'products' => collect([]),
                'search' => $search,
                'pagination' => [
                    'current_page' => 1,
                    'total_pages' => 1
                ],
                'error' => $e->getMessage()
            ]);
        }
    }

    public function show($id)
    {
        $apiUrl = env('BLATIK_SAE_API_URL') . '/product/get_product';

        try {
            $response = Http::get($apiUrl, [
                'productId' => $id
            ]);

            if ($response->failed()) {
                return redirect()->route('user.product')->with('error', 'Produk tidak ditemukan');
            }

            $data = $response->json();

            // Handle potential different response structure or missing data
            $product = $data['product'] ?? $data; 

            $product = $product['data'];

            // dd($product);

            return view('components.user-product-detail', [
                'title' => $product['name'] ?? 'Detail Produk',
                'product' => $product
            ]);

        } catch (\Throwable $e) {
            return redirect()->route('user.product')->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }
}
