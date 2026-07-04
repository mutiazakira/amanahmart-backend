<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Product;

class ProductController extends Controller
{
    // READ: Menampilkan semua produk
    public function index()
    {
    $products = Product::with('category')->get();
    return response()->json([
        'success' => true,
        'message' => 'Daftar produk berhasil diambil',
        'data' => $products,
    ]);
    }

    // CREATE: Menambah produk baru
    public function store(Request $request)
    {
    $validated = $request->validate([
        'category_id' => 'required|exists:categories,id',
        'nama_produk' => 'required|string|max:255',
        'harga' => 'required|integer|min:0',
        'stok' => 'required|integer|min:0',
        'deskripsi' => 'nullable|string',
        'gambar' => 'nullable|string',
    ]);

    $product = Product::create($validated);

    return response()->json([
        'success' => true,
        'message' => 'Produk berhasil ditambahkan',
        'data' => $product,
    ], 201);
    }

    // READ DETAIL: Menampilkan 1 produk spesifik
    public function show(string $id)
    {
    $product = Product::with('category')->find($id);

    if (!$product) {
        return response()->json([
            'success' => false,
            'message' => 'Produk tidak ditemukan'
        ], 404);
    }

    return response()->json([
        'success' => true,
        'message' => 'Detail produk berhasil diambil',
        'data' => $product
    ]);
    }

    // UPDATE: Mengubah data produk
    public function update(Request $request, string $id)
    {
    $product = Product::find($id);

    if (!$product) {
        return response()->json([
            'success' => false,
            'message' => 'Produk tidak ditemukan'
        ], 404);
    }

    $validated = $request->validate([
        'category_id' => 'required|exists:categories,id',
        'nama_produk' => 'required|string|max:255',
        'harga' => 'required|integer|min:0',
        'stok' => 'required|integer|min:0',
        'deskripsi' => 'nullable|string',
        'gambar' => 'nullable|string',
    ]);

    $product->update($validated);

    return response()->json([
        'success' => true,
        'message' => 'Produk berhasil diperbarui',
        'data' => $product
    ]);
    }

    // DELETE: Menghapus produk
    public function destroy(string $id)
    {
    $product = Product::find($id);

    if (!$product) {
        return response()->json([
            'success' => false,
            'message' => 'Produk tidak ditemukan'
        ], 404);
    }

    $product->delete();

    return response()->json([
        'success' => true,
        'message' => 'Produk berhasil dihapus'
    ]);
    }
}