<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\BlatikSaeApi;
use Illuminate\Support\Facades\Storage;

class AdminProductController extends Controller
{
    protected $api;

    public function __construct(BlatikSaeApi $api)
    {
        $this->api = $api;
    }

    public function index(Request $request)
    {
        $page = $request->query('page', 1);

        $products = $this->api->getProducts(1, 1000);

        // dd($products);

        return view('components.admin-product', [
            'products' => $products['products'],
            'pagination' => $products
        ]);
    }

    public function create()
    {
        $categories = $this->api->getCategories();
        return view('components.admin-product-add', compact('categories'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required',
            'categoryId' => 'required',
            'price' => 'required',
            'stock' => 'required',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $imageUrl = null;

        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('products', 'public');
            $imageUrl = $path; // hanya relative path!
        }

        try {

            $this->api->addProduct([
                'name' => $request->name,
                'categoryId' => $request->categoryId,
                'desc' => $request->desc,
                'price' => $request->price,
                'stock' => $request->stock,
                'imageUrl' => $imageUrl,
            ]);

            return redirect()->route('admin.product')
                ->with('success', 'Produk berhasil ditambahkan');
        } catch (\Exception $e) {

            return redirect()->back()
                ->with('error', $e->getMessage());
        }
    }

    public function edit($id)
    {
        $product = $this->api->getProductById($id);
        $categories = $this->api->getCategories();

        return view('components.admin-product-edit', compact('product', 'categories'));
    }

    public function update(Request $request, $id)
    {
        $old = $this->api->getProductById($id)['data'] ?? null;

        if (!$old) {
            return back()->with('error', 'Produk tidak ditemukan');
        }

        $payload = $request->all();

        if ($request->hasFile('image')) {

            // Hapus file lama
            if (!empty($old['image_url'])) {
                Storage::disk('public')->delete($old['image_url']);
            }

            $path = $request->file('image')->store('products', 'public');

            $payload['imageUrl'] = $path;
        }

        unset($payload['_token'], $payload['image']);

        try {

            $this->api->updateProduct($id, $payload);

            return redirect()->route('admin.product')
                ->with('success', 'Produk berhasil diperbarui');
        } catch (\Exception $e) {

            return redirect()->back()
                ->with('error', $e->getMessage());
        }
    }

    public function delete(Request $request)
    {
        $id = $request->id;

        $old = $this->api->getProductById($id)['data'] ?? null;

        if ($old && !empty($old['image_url'])) {
            Storage::disk('public')->delete($old['image_url']);
        }

        try {

            $this->api->deleteProduct($id);

            return redirect()->route('admin.product')
                ->with('success', 'Produk berhasil dihapus');
        } catch (\Exception $e) {

            return redirect()->back()
                ->with('error', $e->getMessage());
        }
    }
}
