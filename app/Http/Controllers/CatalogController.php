<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

class CatalogController extends Controller
{
    private const SORTS = ['semua', 'latest', 'price_asc', 'price_desc', 'discount'];

    public function index(Request $request): View
    {
        $rawSort = (string) $request->query('sort', 'latest');
        $sort    = in_array($rawSort, self::SORTS, true) ? $rawSort : 'latest';

        // Saat memilih "semua", tampilkan seluruh kategori & abaikan kata kunci lama
        $search   = $sort === 'semua' ? '' : trim((string) $request->query('q', ''));
        $category = $sort === 'semua' ? '' : trim((string) $request->query('category', ''));

        $like = '%'.addcslashes($search, '%_\\').'%';

        $products = Product::query()
            ->listed()
            ->with([
                'store:id,name,pickup_start,pickup_end',
                'category:id,name,slug',
            ])
            ->when($search !== '', function ($query) use ($like) {
                $query->where(function ($subQuery) use ($like) {
                    $subQuery->where('name', 'like', $like)
                        ->orWhereHas('store', fn ($s) => $s->where('name', 'like', $like));
                });
            })
            ->when($category !== '', function ($query) use ($category) {
                $query->whereHas('category', fn ($c) => $c->where('slug', $category));
            })
            ->when($sort === 'price_asc', fn ($query) => $query->orderBy('discount_price'))
            ->when($sort === 'price_desc', fn ($query) => $query->orderByDesc('discount_price'))
            ->when($sort === 'discount', fn ($query) => $query->orderByDesc('discount_percent'))
            ->when(in_array($sort, ['latest', 'semua'], true), fn ($query) => $query->latest())
            ->paginate(12)
            ->withQueryString();

        return view('catalog.index', [
            'products'   => $products,
            'categories' => Category::orderBy('name')->get(),
            'search'     => $search,
            'category'   => $category,
            'sort'       => $sort,
        ]);
    }
}