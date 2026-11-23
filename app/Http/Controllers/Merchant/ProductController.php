<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Merchant\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as RoutingController;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProductController extends RoutingController
{
    public function index(Request $request): View
    {
        $store = $this->myStore($request);
        $search = trim((string) $request->query('q', ''));

        // Query dimulai dari relasi toko -> penjual hanya melihat produk miliknya
        $products = $store->products()
            ->with('category')
            ->when($search !== '', fn ($q) => $q->where('name', 'like', '%'.addcslashes($search, '%_\\').'%'))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('merchant.products.index', compact('store', 'products', 'search'));
    }

    public function create(Request $request): View
    {
        $store = $this->myStore($request);

        return view('merchant.products.create', [
            'store'      => $store,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $store = $this->myStore($request);

        $data = $request->safe()->except(['image', 'remove_image']);
        $data['is_available'] = $request->boolean('is_available');

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('products', 'public');
        }

        // store_id diambil dari toko milik user yang login, BUKAN dari input form
        $store->products()->create($data);

        return redirect()->route('merchant.products.index')
            ->with('success', 'Produk berhasil ditambahkan.');
    }

    public function edit(Request $request, Product $product): View
    {
        Gate::authorize('update', $product);

        return view('merchant.products.edit', [
            'store'      => $this->myStore($request),
            'product'    => $product,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        Gate::authorize('update', $product);

        $data = $request->safe()->except(['image', 'remove_image']);
        $data['is_available'] = $request->boolean('is_available');

        // Ganti foto: simpan yang baru, hapus yang lama
        if ($request->hasFile('image')) {
            $this->deleteImage($product);
            $data['image'] = $request->file('image')->store('products', 'public');
        } elseif ($request->boolean('remove_image')) {
            $this->deleteImage($product);
            $data['image'] = null;
        }

        $product->update($data); // discount_price dihitung ulang otomatis oleh model

        return redirect()->route('merchant.products.index')
            ->with('success', 'Produk berhasil diperbarui.');
    }

    // Update cepat stok harian langsung dari tabel
    public function updateStock(Request $request, Product $product): RedirectResponse
    {
        Gate::authorize('update', $product);

        $validated = $request->validate([
            'stock' => ['required', 'integer', 'min:0', 'max:10000'],
        ]);

        $product->update(['stock' => $validated['stock']]);

        return back()->with('success', $validated['stock'] === 0
            ? "Stok {$product->name} diset habis."
            : "Stok {$product->name} diperbarui menjadi {$validated['stock']}.");
    }

    public function destroy(Product $product): RedirectResponse
    {
        Gate::authorize('delete', $product);

        $this->deleteImage($product);
        $product->delete();

        return redirect()->route('merchant.products.index')
            ->with('success', 'Produk berhasil dihapus.');
    }

    /* ------------------------------ Helper ------------------------------ */

    private function myStore(Request $request): Store
    {
        return $request->user()->store
            ?? abort(403, 'Profil toko Anda belum tersedia. Hubungi admin.');
    }

    private function deleteImage(Product $product): void
    {
        if ($product->image) {
            Storage::disk('public')->delete($product->image);
        }
    }
}
