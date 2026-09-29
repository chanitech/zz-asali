<?php

namespace App\Services\Cart;

use App\Enums\CartIssue;
use App\Exceptions\CartException;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\Checkout\CouponService;
use App\Services\Pricing\PriceCalculator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The shopper's cart. Signed-in shoppers own a cart by account; guests are recognised by a cookie.
 * Registered as a scoped service, so it lives for one request.
 */
class CartService
{
    public const COOKIE = 'cart_token';

    private ?Cart $cart = null;

    private bool $resolved = false;

    private ?CartSummary $summary = null;

    /** Token of a guest cart created during this request; its cookie is not readable until the next one. */
    private ?string $issuedToken = null;

    public function __construct(
        private readonly PriceCalculator $prices,
        private readonly CouponService $coupons,
        private readonly Availability $availability,
    ) {}

    /** The shopper's cart, if they have started one. */
    public function cart(): ?Cart
    {
        if (! $this->resolved) {
            $this->resolved = true;
            $this->cart = $this->lookup();
        }

        return $this->cart;
    }

    /** Number of units in the cart. Cheap enough to call on every page. */
    public function count(): int
    {
        return (int) ($this->cart()?->quantity_sum ?? 0);
    }

    /**
     * @throws CartException when the variant cannot be bought in that quantity
     */
    public function add(ProductVariant $variant, int $quantity = 1): void
    {
        $quantity = max(1, $quantity);
        $variant->loadMissing('product.category');
        $user = auth()->user();

        if ($issue = $this->availability->issueFor($variant, 1, $user)) {
            throw new CartException($this->sentence($issue, $variant));
        }

        $cart = $this->cartOrCreate();

        DB::transaction(function () use ($cart, $variant, $quantity) {
            $item = $cart->items()->where('product_variant_id', $variant->id)->lockForUpdate()->first();
            $inCart = $item?->quantity ?? 0;
            $wanted = $inCart + $quantity;

            $this->assertWithinLimits($variant, $wanted, $inCart);

            $item
                ? $item->update(['quantity' => $wanted])
                : $cart->items()->create(['product_variant_id' => $variant->id, 'quantity' => $wanted]);
        });

        $this->forget();
    }

    /**
     * Sets a line's quantity, clamped to what is in stock. Zero or less removes the line.
     *
     * @return string|null a notice when the quantity had to be reduced
     */
    public function setQuantity(int $itemId, int $quantity): ?string
    {
        $item = $this->cart()?->items()->with('variant')->find($itemId);

        if ($item === null) {
            return null;
        }

        if ($quantity <= 0) {
            $item->delete();
            $this->forget();

            return null;
        }

        $max = $item->variant ? $this->availability->maxQuantity($item->variant) : 0;
        $notice = null;

        if ($max > 0 && $quantity > $max) {
            $quantity = $max;
            $notice = $max === (int) config('shop.max_line_quantity')
                ? __('You can order up to :max of one item.', ['max' => $max])
                : __('Only :count left in stock.', ['count' => $max]);
        }

        if ($max > 0) {
            $item->update(['quantity' => $quantity]);
        }

        $this->forget();

        return $notice;
    }

    public function remove(int $itemId): void
    {
        $this->cart()?->items()->whereKey($itemId)->delete();

        $this->forget();
    }

    /**
     * @throws CartException when the code cannot be used on this cart
     */
    public function applyCoupon(string $code): Coupon
    {
        if (trim($code) === '') {
            throw new CartException(__('Enter a discount code.'));
        }

        $coupon = $this->coupons->find($code) ?? throw new CartException(__("That code isn't valid."));
        $summary = $this->summary();

        if ($summary->isEmpty()) {
            throw new CartException(__('Add something to your cart first.'));
        }

        $this->coupons->assertUsable($coupon, $summary->subtotal, auth()->user());

        $this->cart()->update(['coupon_id' => $coupon->id]);
        $this->forget();

        return $coupon;
    }

    public function removeCoupon(): void
    {
        $this->cart()?->update(['coupon_id' => null]);

        $this->forget();
    }

    /**
     * Brings the cart in line with the shelf: drops lines that can no longer be bought and
     * trims quantities to stock. Returns one notice per change, for the shopper.
     *
     * @return array<int, string>
     */
    public function reconcile(): array
    {
        $notices = [];

        foreach ($this->summary()->lines as $line) {
            if ($line->issue === null) {
                continue;
            }

            $name = "{$line->product->tr('name')} ({$line->variant->tr('label')})";
            $stillBuyable = $this->availability->issueFor($line->variant, 1, auth()->user()) === null;

            if ($stillBuyable) {
                $quantity = $this->availability->maxQuantity($line->variant);
                $line->item->update(['quantity' => $quantity]);
                $notices[] = __('We reduced :name to :quantity because that is all we have.', ['name' => $name, 'quantity' => $quantity]);
            } else {
                $line->item->delete();
                $notices[] = __(':name is no longer available and was removed from your cart.', ['name' => $name]);
            }
        }

        if ($notices !== []) {
            $this->forget();
        }

        return $notices;
    }

    public function summary(): CartSummary
    {
        return $this->summary ??= $this->buildSummary();
    }

    /**
     * Moves a guest's cart into the account's cart when they sign in.
     */
    public function mergeGuestCart(User $user, string $token): void
    {
        $guest = Cart::query()->whereNull('user_id')->where('token', $token)->with('items')->first();

        if ($guest === null) {
            return;
        }

        DB::transaction(function () use ($guest, $user) {
            $target = Cart::query()->firstOrCreate(['user_id' => $user->id]);

            foreach ($guest->items as $guestItem) {
                $existing = $target->items()->where('product_variant_id', $guestItem->product_variant_id)->first();
                $quantity = min(($existing?->quantity ?? 0) + $guestItem->quantity, (int) config('shop.max_line_quantity'));

                $existing
                    ? $existing->update(['quantity' => $quantity])
                    : $target->items()->create(['product_variant_id' => $guestItem->product_variant_id, 'quantity' => $quantity]);
            }

            if ($target->coupon_id === null && $guest->coupon_id !== null) {
                $target->update(['coupon_id' => $guest->coupon_id]);
            }

            $guest->delete();
        });

        $this->forget();
    }

    private function lookup(): ?Cart
    {
        $carts = Cart::query()->withSum('items as quantity_sum', 'quantity');

        if ($user = auth()->user()) {
            return $carts->where('user_id', $user->id)->first();
        }

        $token = $this->issuedToken ?? request()->cookie(self::COOKIE);

        return is_string($token) && $token !== ''
            ? $carts->whereNull('user_id')->where('token', $token)->first()
            : null;
    }

    private function cartOrCreate(): Cart
    {
        if ($cart = $this->cart()) {
            return $cart;
        }

        if ($user = auth()->user()) {
            $cart = Cart::query()->firstOrCreate(['user_id' => $user->id]);
        } else {
            $cart = Cart::query()->create(['token' => $this->issuedToken = Str::random(40)]);

            Cookie::queue(Cookie::make(
                self::COOKIE,
                $cart->token,
                60 * 24 * (int) config('shop.cart_cookie_days'),
                httpOnly: true,
                sameSite: 'lax',
            ));
        }

        $this->resolved = true;

        return $this->cart = $cart;
    }

    /**
     * @throws CartException
     */
    private function assertWithinLimits(ProductVariant $variant, int $wanted, int $inCart): void
    {
        $max = $this->availability->maxQuantity($variant);

        if ($wanted <= $max) {
            return;
        }

        if ($max === (int) config('shop.max_line_quantity') && $variant->stock >= $max) {
            throw new CartException(__('You can order up to :max of one item.', ['max' => $max]));
        }

        throw new CartException($inCart > 0
            ? __('You already have :count in your cart, and only :stock are in stock.', ['count' => $inCart, 'stock' => $variant->stock])
            : __('Only :count left in stock.', ['count' => $variant->stock]));
    }

    private function sentence(CartIssue $issue, ProductVariant $variant): string
    {
        return match ($issue) {
            CartIssue::SoldOut => __('Sorry, :name (:size) is sold out.', ['name' => $variant->product->tr('name'), 'size' => $variant->tr('label')]),
            CartIssue::WholesaleOnly => __('This product is for approved wholesale accounts only.'),
            default => __('Sorry, that product is no longer available.'),
        };
    }

    private function buildSummary(): CartSummary
    {
        $cart = $this->cart();
        $user = auth()->user();

        /** @var Collection<int, CartItem> $items */
        $items = $cart === null ? new Collection : $cart->items()->with([
            'variant' => fn ($variants) => $variants->withTrashed()->with('wholesalePrices'),
            'variant.product' => fn ($products) => $products->withTrashed()->with(['category', 'media']),
        ])->orderBy('id')->get();

        $lines = $items
            ->filter(fn (CartItem $item) => $item->variant?->product !== null)
            ->map(fn (CartItem $item) => new CartLine(
                item: $item,
                variant: $item->variant,
                product: $item->variant->product,
                quantity: $item->quantity,
                unitPrice: $this->prices->unitPrice($item->variant, $item->quantity, $user),
                issue: $this->availability->issueFor($item->variant, $item->quantity, $user),
            ))
            ->values();

        $subtotal = $lines->sum(fn (CartLine $line) => $line->total());
        [$coupon, $discount, $notice] = $this->resolveCoupon($cart, $subtotal, $user);

        return new CartSummary($lines, $subtotal, $coupon, $discount, $notice);
    }

    /**
     * A coupon that stopped being valid is dropped from the cart, with a notice.
     *
     * @return array{0: ?Coupon, 1: int, 2: ?string}
     */
    private function resolveCoupon(?Cart $cart, int $subtotal, ?User $user): array
    {
        $coupon = $cart?->coupon_id ? Coupon::query()->find($cart->coupon_id) : null;

        if ($coupon === null) {
            return [null, 0, null];
        }

        try {
            $this->coupons->assertUsable($coupon, $subtotal, $user);
        } catch (CartException $e) {
            $cart->update(['coupon_id' => null]);

            return [null, 0, __(':code was removed.', ['code' => $coupon->code]).' '.$e->getMessage()];
        }

        return [$coupon, $this->coupons->discountFor($coupon, $subtotal), null];
    }

    private function forget(): void
    {
        $this->summary = null;
        $this->resolved = false;
        $this->cart = null;
    }
}
