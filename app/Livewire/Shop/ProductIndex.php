<?php

namespace App\Livewire\Shop;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Support\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * The shop grid, shared by /shop and /category/{slug}. Filters live in the query string.
 */
class ProductIndex extends Component
{
    use WithPagination;

    public const PER_PAGE = 12;

    public const SORTS = [
        'featured' => 'Featured',
        'newest' => 'Newest',
        'popular' => 'Best selling',
        'rating' => 'Top rated',
        'price_asc' => 'Price: low to high',
        'price_desc' => 'Price: high to low',
    ];

    /** Size buckets by variant weight in grams: [label, from, to (null = no upper bound)]. */
    public const SIZES = [
        'small' => ['Up to 300 g', 0, 300],
        'medium' => ['300 – 600 g', 301, 600],
        'large' => ['600 g – 2 kg', 601, 2000],
        'bulk' => ['Over 2 kg', 2001, null],
    ];

    #[Locked]
    public ?string $categorySlug = null;

    #[Url(as: 'q')]
    public string $search = '';

    /** @var array<int, string> */
    #[Url]
    public array $type = [];

    /** @var array<int, string> */
    #[Url]
    public array $source = [];

    /** @var array<int, string> */
    #[Url]
    public array $size = [];

    #[Url]
    public string $min = '';

    #[Url]
    public string $max = '';

    #[Url(as: 'stock')]
    public bool $inStock = false;

    #[Url]
    public string $sort = '';

    public function mount(?Category $category = null): void
    {
        if ($category) {
            abort_unless($category->is_active, 404);

            $this->categorySlug = $category->slug;
        }
    }

    public function updated(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'type', 'source', 'size', 'min', 'max', 'inStock', 'sort');
        $this->resetPage();
    }

    public function removeFilter(string $group, ?string $value = null): void
    {
        match ($group) {
            'type', 'source', 'size' => $this->{$group} = array_values(array_diff($this->{$group}, [$value])),
            'price' => $this->reset('min', 'max'),
            'stock' => $this->inStock = false,
            default => null,
        };

        $this->resetPage();
    }

    #[Computed]
    public function category(): ?Category
    {
        return $this->categorySlug
            ? Category::query()->active()->where('slug', $this->categorySlug)->firstOrFail()
            : null;
    }

    /**
     * @return Collection<int, Category>
     */
    #[Computed]
    public function categories(): Collection
    {
        return Category::query()->active()->ordered()
            ->withCount(['products' => fn (Builder $products) => $products->where('is_active', true)->visibleTo(auth()->user())])
            ->get();
    }

    /**
     * @return Collection<int, ProductAttribute>
     */
    #[Computed]
    public function facets(): Collection
    {
        return ProductAttribute::query()->where('is_filterable', true)->orderBy('sort_order')->with('values')->get()->keyBy('slug');
    }

    #[Computed]
    public function resolvedSort(): string
    {
        if (array_key_exists($this->sort, self::SORTS)) {
            return $this->sort;
        }

        return trim($this->search) !== '' ? 'relevance' : 'featured';
    }

    /**
     * The removable "chips" shown above the results for each active filter.
     *
     * @return array<int, array{label: string, group: string, value: ?string}>
     */
    #[Computed]
    public function chips(): array
    {
        $chips = [];

        foreach (['type' => 'honey-type', 'source' => 'floral-source'] as $group => $attributeSlug) {
            $values = $this->facets->get($attributeSlug)?->values->mapWithKeys(fn ($value) => [$value->slug => $value->tr('value')]) ?? collect();

            foreach ($this->{$group} as $slug) {
                if (is_string($slug) && $values->has($slug)) {
                    $chips[] = ['label' => $values[$slug], 'group' => $group, 'value' => $slug];
                }
            }
        }

        foreach ($this->size as $key) {
            if (is_string($key) && isset(self::SIZES[$key])) {
                $chips[] = ['label' => __(self::SIZES[$key][0]), 'group' => 'size', 'value' => $key];
            }
        }

        $min = $this->minorPrice($this->min);
        $max = $this->minorPrice($this->max);

        if ($min !== null || $max !== null) {
            $chips[] = [
                'label' => match (true) {
                    $min !== null && $max !== null => Money::format($min).' – '.Money::format($max),
                    $min !== null => __('From :amount', ['amount' => Money::format($min)]),
                    default => __('Up to :amount', ['amount' => Money::format($max)]),
                },
                'group' => 'price',
                'value' => null,
            ];
        }

        if ($this->inStock) {
            $chips[] = ['label' => __('In stock'), 'group' => 'stock', 'value' => null];
        }

        return $chips;
    }

    /**
     * @return LengthAwarePaginator<int, Product>
     */
    #[Computed]
    public function products(): LengthAwarePaginator
    {
        $products = Product::query()
            ->active()
            ->visibleTo(auth()->user())
            ->forCards()
            ->withMin(['variants as min_price' => fn (Builder $variants) => $variants->where('is_active', true)], 'price');

        if ($this->category) {
            $products->where('products.category_id', $this->category->id);
        }

        if (trim($this->search) !== '') {
            $products->search($this->search);
        }

        $this->filterByAttribute($products, 'honey-type', $this->type);
        $this->filterByAttribute($products, 'floral-source', $this->source);
        $this->filterBySize($products);
        $this->filterByPrice($products);

        if ($this->inStock) {
            $products->available();
        }

        $this->applySort($products);

        return $products->paginate(self::PER_PAGE);
    }

    /**
     * @param  Builder<Product>  $products
     * @param  array<int, mixed>  $slugs
     */
    private function filterByAttribute(Builder $products, string $attributeSlug, array $slugs): void
    {
        $slugs = array_values(array_filter($slugs, is_string(...)));
        $attribute = $this->facets->get($attributeSlug);

        if ($slugs === [] || $attribute === null) {
            return;
        }

        $products->whereHas('attributeValues', fn (Builder $values) => $values
            ->where('attribute_values.attribute_id', $attribute->id)
            ->whereIn('attribute_values.slug', $slugs));
    }

    /**
     * @param  Builder<Product>  $products
     */
    private function filterBySize(Builder $products): void
    {
        $buckets = array_intersect_key(self::SIZES, array_flip(array_filter($this->size, is_string(...))));

        if ($buckets === []) {
            return;
        }

        $products->whereHas('variants', fn (Builder $variants) => $variants
            ->where('is_active', true)
            ->where(function (Builder $weights) use ($buckets) {
                foreach ($buckets as [, $from, $to]) {
                    $weights->orWhere(fn (Builder $range) => $range
                        ->where('weight_grams', '>=', $from)
                        ->when($to !== null, fn (Builder $range) => $range->where('weight_grams', '<=', $to)));
                }
            }));
    }

    /**
     * @param  Builder<Product>  $products
     */
    private function filterByPrice(Builder $products): void
    {
        $min = $this->minorPrice($this->min);
        $max = $this->minorPrice($this->max);

        if ($min === null && $max === null) {
            return;
        }

        $products->whereHas('variants', fn (Builder $variants) => $variants
            ->where('is_active', true)
            ->when($min !== null, fn (Builder $variants) => $variants->where('price', '>=', $min))
            ->when($max !== null, fn (Builder $variants) => $variants->where('price', '<=', $max)));
    }

    /**
     * @param  Builder<Product>  $products
     */
    private function applySort(Builder $products): void
    {
        match ($this->resolvedSort) {
            'relevance' => $products->orderByRelevance($this->search)->orderByDesc('units_sold'),
            'newest' => $products->latest('products.created_at')->orderByDesc('products.id'),
            'popular' => $products->orderByDesc('units_sold')->orderBy('products.name'),
            'rating' => $products->orderByDesc('rating_average')->orderByDesc('rating_count'),
            'price_asc' => $products->orderBy('min_price')->orderBy('products.name'),
            'price_desc' => $products->orderByDesc('min_price')->orderBy('products.name'),
            default => $products->orderByDesc('is_featured')->orderByDesc('units_sold')->orderBy('products.name'),
        };
    }

    /** Converts a price typed by the shopper into minor units, or null when blank or invalid. */
    private function minorPrice(string $input): ?int
    {
        $input = trim($input);

        if ($input === '' || ! is_numeric($input) || (float) $input < 0) {
            return null;
        }

        return Money::toMinor((float) $input);
    }

    public function render(): View
    {
        $category = $this->category;

        return view('livewire.shop.product-index')->layout('components.shop-layout', [
            'title' => $category ? ($category->tr('meta_title') ?: $category->tr('name')) : __('Shop'),
            'description' => $category ? ($category->tr('meta_description') ?: $category->tr('description')) : null,
        ]);
    }
}
