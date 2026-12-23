<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\BlatikSaeApi;
use Illuminate\Support\Facades\Storage;

class AdminCategoryController extends Controller
{
    protected $api;

    public function __construct(BlatikSaeApi $api)
    {
        $this->api = $api;
    }

    public function create()
    {
        return view('components.admin-category-add');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $path = null;

        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('categories', 'public'); // relative path
        }

        $this->api->addCategory([
            'name' => $request->name,
            'desc' => $request->desc,
            'imageUrl' => $path, // <– simpan hanya relative path
        ]);

        return redirect()->route('admin.product')->with('success', 'Kategori berhasil ditambahkan');
    }

    
    public function edit($id)
    {
        $category = $this->api->getCategoryById($id);

        if (!isset($category['data'])) {
            return back()->with('error', 'Kategori tidak ditemukan');
        }

        return view('components.admin-category-edit', [
            'category' => $category['data']
        ]);
    }

    public function update(Request $request, $id)
    {
        $old = $this->api->getCategoryById($id)['data'] ?? null;

        if (!$old) {
            return back()->with('error', 'Kategori tidak ditemukan');
        }

        $payload = $request->all();

        if ($request->hasFile('image')) {

            if (!empty($old['image_url'])) {
                Storage::disk('public')->delete($old['image_url']);
            }

            $path = $request->file('image')->store('categories', 'public');

            $payload['imageUrl'] = $path;
        }

        unset($payload['_token'], $payload['image']);

        $payload['categoryId'] = $id;

        // dd($payload);

        $this->api->updateCategory($payload);

        return redirect()->route('admin.product')->with('success', 'Kategori berhasil diperbarui');
    }


    public function delete(Request $request)
    {
        $id = $request->id;

        $old = $this->api->getCategoryById($id)['data'] ?? null;

        if ($old && !empty($old['image_url'])) {
            Storage::disk('public')->delete($old['image_url']);
        }

        $this->api->deleteCategory($id);

        return back()->with('success', 'Kategori berhasil dihapus');
    }
}
