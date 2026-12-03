<?php

namespace App\Http\Controllers;

use App\Enums\AnalyticKey;
use App\Models\Category;
use App\Models\Product;
use App\Services\Analytics;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProductController extends Controller
{
    private const SORTS = [
        'recent' => 'Novedades',
        'price_asc' => 'Precio: de menor a mayor',
        'price_desc' => 'Precio: de mayor a menor',
        'name' => 'Nombre',
    ];

    public function index(Request $request, Analytics $analytics): View
    {
        $filters = $this->filters($request);

        $products = Product::query()
            ->active()
            ->filter($filters)
            ->with('category')
            ->paginate(12)
            ->appends($filters);

        // Búsqueda y filtros solo en la primera página, para no contar la paginación.
        if ($products->currentPage() === 1) {
            if (isset($filters['q'])) {
                $analytics->track(AnalyticKey::ProductSearch, properties: [
                    'q' => $filters['q'],
                    'results' => $products->total(),
                ]);
            }

            $applied = array_diff_key($filters, ['q' => null]);

            if ($applied !== []) {
                $analytics->track(AnalyticKey::ProductFiltered, properties: [...$applied, 'results' => $products->total()]);
            }
        }

        $analytics->impressions($products->items());

        return view('products.index', [
            'products' => $products,
            'filters' => $filters,
            'sorts' => self::SORTS,
            'categories' => Category::orderBy('name')->get(),
            'brands' => Product::query()->active()->whereNotNull('brand')->distinct()->orderBy('brand')->pluck('brand'),
        ]);
    }

    public function show(Product $product, Analytics $analytics): View
    {
        abort_unless($product->is_active, 404);

        $analytics->track(AnalyticKey::ProductViewed, $product);

        return view('products.show', [
            'product' => $product->load('category'),
            'related' => Product::query()
                ->active()
                ->where('category_id', $product->category_id)
                ->whereKeyNot($product->id)
                ->limit(4)
                ->get(),
        ]);
    }

    /**
     * Sanea los parámetros: un filtro mal formado en la URL se ignora en lugar de dar error.
     */
    private function filters(Request $request): array
    {
        $text = function (string $key) use ($request): ?string {
            $value = $request->query($key);

            return is_string($value) && trim($value) !== '' ? Str::limit(trim($value), 100, '') : null;
        };

        $price = function (string $key) use ($text): ?float {
            $value = $text($key);

            return is_numeric($value) && $value >= 0 && $value <= 1_000_000 ? (float) $value : null;
        };

        $sort = $text('sort');

        return array_filter([
            'q' => $text('q'),
            'category' => $text('category'),
            'brand' => $text('brand'),
            'min_price' => $price('min_price'),
            'max_price' => $price('max_price'),
            'in_stock' => $request->boolean('in_stock') ?: null,
            'sort' => $sort !== 'recent' && array_key_exists($sort ?? '', self::SORTS) ? $sort : null,
        ], fn ($value) => $value !== null);
    }
}
