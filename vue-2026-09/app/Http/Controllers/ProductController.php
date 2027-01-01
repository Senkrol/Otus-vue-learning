<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    /**
     * Display the product catalog.
     */
    public function index(Request $request): Response
    {
        $filters = [
            'search' => trim((string) $request->query('search', '')),
            'category' => (string) $request->query('category', ''),
            'price_from' => $this->priceFilter($request->query('price_from')),
            'price_to' => $this->priceFilter($request->query('price_to')),
        ];

        $products = Product::query()
            ->when($filters['search'] !== '', fn (Builder $query) => $query->where('name', 'like', "%{$filters['search']}%"))
            ->when($filters['category'] !== '', fn (Builder $query) => $query->where('category', $filters['category']))
            ->when($filters['price_from'] !== '', fn (Builder $query) => $query->where('price', '>=', (float) $filters['price_from']))
            ->when($filters['price_to'] !== '', fn (Builder $query) => $query->where('price', '<=', (float) $filters['price_to']))
            ->orderBy('id')
            ->get();

        return Inertia::render('Products', [
            'products' => $products,
            'categories' => Product::query()
                ->whereNotNull('category')
                ->distinct()
                ->orderBy('category')
                ->pluck('category'),
            'filters' => $filters,
        ]);
    }

    /**
     * Normalize a price query value, ignoring non-numeric input.
     */
    private function priceFilter(mixed $value): string
    {
        $value = trim((string) $value);

        return is_numeric($value) && (float) $value >= 0 ? $value : '';
    }
}
