<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentChannel;
use App\Models\Product;
use App\Models\User;
use App\Services\AffiliateCommissionService;
use App\Services\Cart\HybridCartService;
use App\Services\Payments\PaymentGatewayManager;
use App\Services\Shipping\ShippingService;
use App\Support\PhoneNormalizer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class CartAndCheckoutController extends Controller
{
    /**
     * Available shipping courier rates for physical merchandise.
     *
     * @return array<string, array{label: string, cost: float}>
     */
    public static function courierOptions(): array
    {
        return [
            'JNE REG' => ['label' => 'JNE Reguler (2-3 Hari)', 'cost' => 15000],
            'J&T Express' => ['label' => 'J&T Express EZ (2-3 Hari)', 'cost' => 18000],
            'SiCepat REG' => ['label' => 'SiCepat Reguler (2-3 Hari)', 'cost' => 16000],
            'Pickup MIQA' => ['label' => 'Ambil di Sekretariat MIQA (Gratis Ongkir)', 'cost' => 0],
        ];
    }

    /**
     * Display the hybrid shopping cart.
     */
    public function cart(HybridCartService $cart): View
    {
        return view('storefront.cart', [
            'items' => $cart->items(),
            'subtotal' => $cart->subtotal(),
            'hasMerchandise' => $cart->hasMerchandise(),
            'cartCount' => $cart->count(),
        ]);
    }

    /**
     * Add a product item to the hybrid shopping cart.
     */
    public function addToCart(Request $request, HybridCartService $cart): RedirectResponse
    {
        $cart->captureUtm($request);

        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['nullable', 'integer', 'min:1'],
            'batch_id' => ['nullable', 'integer'],
            'product_variant_id' => ['nullable', 'integer'],
            'variant_id' => ['nullable', 'integer'],
            'payment_scheme' => ['nullable', 'string', 'in:full,installment'],
            'redirect_to' => ['nullable', 'string'],
        ]);

        $resolvedVariantId = $validated['product_variant_id'] ?? $validated['variant_id'] ?? null;

        $product = Product::where('id', $validated['product_id'])
            ->where('is_active', true)
            ->where('approval_status', 'approved')
            ->firstOrFail();

        if (! $cart->canUserPurchaseProduct($product, Auth::user())) {
            return redirect()->route('storefront.show', $product->slug)
                ->with('error', 'Produk ini eksklusif untuk Alumni MIQANS. Silakan login dengan akun Alumni Anda untuk membelinya.');
        }

        $cart->add(
            product: $product,
            quantity: (int) ($validated['quantity'] ?? 1),
            batchId: isset($validated['batch_id']) ? (int) $validated['batch_id'] : null,
            variantId: $resolvedVariantId !== null ? (int) $resolvedVariantId : null,
            paymentScheme: $validated['payment_scheme'] ?? null,
        );

        session()->flash('tracked_add_to_cart', [
            'content_id' => $product->id,
            'content_name' => $product->name,
            'content_type' => $product->type,
            'value' => (float) $product->price,
            'currency' => 'IDR',
        ]);

        if (($validated['redirect_to'] ?? '') === 'checkout') {
            return redirect()->route('checkout.index')->with('success', "{$product->name} berhasil ditambahkan. Silakan selesaikan checkout.");
        }

        return redirect()->route('cart.index')->with('success', "{$product->name} berhasil ditambahkan ke keranjang.");
    }

    /**
     * Update item quantity in cart.
     */
    public function updateCart(Request $request, string $rowId, HybridCartService $cart): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:0'],
        ]);

        $cart->updateQuantity($rowId, (int) $validated['quantity']);

        return redirect()->route('cart.index')->with('success', 'Keranjang belanja berhasil diperbarui.');
    }

    /**
     * Remove an item from cart.
     */
    public function removeFromCart(string $rowId, HybridCartService $cart): RedirectResponse
    {
        $cart->remove($rowId);

        return redirect()->route('cart.index')->with('success', 'Item berhasil dihapus dari keranjang.');
    }

    /**
     * Display the hybrid checkout page.
     */
    public function checkout(Request $request, HybridCartService $cart, ShippingService $shipping): View|RedirectResponse
    {
        $cart->captureUtm($request);

        $items = $cart->items();
        if (empty($items)) {
            return redirect()->route('storefront.index')->with('error', 'Keranjang belanja Anda masih kosong.');
        }

        $couponCode = $request->query('coupon', session(HybridCartService::SESSION_COUPON_KEY));
        $appliedCoupon = $cart->findValidCoupon($couponCode);

        if ($appliedCoupon && ! $cart->isCouponEligibleForUser($appliedCoupon, Auth::user())) {
            session()->forget(HybridCartService::SESSION_COUPON_KEY);
            $appliedCoupon = null;
        }

        $subtotal = $cart->subtotal();
        $discountAmount = $cart->calculateDiscount($subtotal, $appliedCoupon);

        $hasMerchandise = $cart->hasMerchandise();
        $totalWeightGrams = $hasMerchandise ? $cart->totalWeightGrams() : 0;
        $selectedDestination = (string) old('shipping_destination', 'bandung');
        $destinationOptions = ShippingService::destinationOptions();
        $courierOptions = $hasMerchandise ? $shipping->calculateRates($totalWeightGrams, $selectedDestination) : [];
        $ratesMatrix = $hasMerchandise ? $shipping->ratesMatrix($totalWeightGrams) : [];

        $activeChannels = PaymentChannel::with('paymentGateway')
            ->where('is_active', true)
            ->whereHas('paymentGateway', fn ($q) => $q->where('is_active', true))
            ->get();

        $automaticChannels = $activeChannels->where('is_manual', false)->values();
        $manualChannels = $activeChannels->where('is_manual', true)->values();

        return view('storefront.checkout', [
            'items' => $items,
            'subtotal' => $subtotal,
            'appliedCoupon' => $appliedCoupon,
            'discountAmount' => $discountAmount,
            'hasMerchandise' => $hasMerchandise,
            'totalWeightGrams' => $totalWeightGrams,
            'destinationOptions' => $destinationOptions,
            'selectedDestination' => $selectedDestination,
            'courierOptions' => $courierOptions,
            'ratesMatrix' => $ratesMatrix,
            'automaticChannels' => $automaticChannels,
            'manualChannels' => $manualChannels,
            'cartCount' => $cart->count(),
        ]);
    }

    /**
     * Apply or remove a promo coupon code on checkout.
     */
    public function applyCoupon(Request $request, HybridCartService $cart): RedirectResponse
    {
        $code = strtoupper(trim((string) $request->input('coupon_code', '')));

        if (blank($code)) {
            session()->forget(HybridCartService::SESSION_COUPON_KEY);

            return redirect()->route('checkout.index')->with('success', 'Kupon promo dihapus.');
        }

        $coupon = $cart->findValidCoupon($code);

        if (! $coupon) {
            return redirect()->route('checkout.index')->with('error', "Kode kupon '{$code}' tidak valid, sudah kadaluarsa, atau kuota telah habis.");
        }

        if (! $cart->isCouponEligibleForUser($coupon, Auth::user())) {
            session()->forget(HybridCartService::SESSION_COUPON_KEY);

            return redirect()->route('checkout.index')->with('error', 'Kupon ini khusus untuk Alumni MIQANS.');
        }

        if (! $cart->isCouponEligibleForCart($coupon)) {
            session()->forget(HybridCartService::SESSION_COUPON_KEY);

            return redirect()->route('checkout.index')->with('error', 'Kupon promo ini hanya berlaku untuk produk digital dari kreator terkait.');
        }

        session([HybridCartService::SESSION_COUPON_KEY => $coupon->code]);

        return redirect()->route('checkout.index')->with('success', "Kupon promo '{$coupon->code}' berhasil diterapkan!");
    }

    /**
     * Process hybrid checkout: create User (if guest), Order, OrderItems, PaymentTransaction, and redirect to gateway/manual instructions.
     */
    public function processCheckout(
        Request $request,
        HybridCartService $cart,
        PaymentGatewayManager $gatewayManager,
        ShippingService $shipping
    ): RedirectResponse {
        $items = $cart->items();
        if (empty($items)) {
            return redirect()->route('storefront.index')->with('error', 'Keranjang belanja Anda kosong.');
        }

        $hasMerchandise = $cart->hasMerchandise();
        $isGuest = ! Auth::check();
        $authUser = Auth::user();
        $mustRequirePhone = $isGuest || blank($authUser?->phone);

        $rules = [
            'payment_channel_id' => ['required', 'integer', 'exists:payment_channels,id'],
            'coupon_code' => ['nullable', 'string'],
            'phone' => $mustRequirePhone
                ? ['required', 'string', 'min:8', 'max:30']
                : ['nullable', 'string', 'max:30'],
        ];

        if ($isGuest) {
            $rules['name'] = ['required', 'string', 'max:255'];
            $rules['email'] = ['required', 'email', 'max:255'];
            $rules['password'] = ['required', 'string', 'min:8'];
        }

        if ($hasMerchandise) {
            $rules['shipping_address'] = ['required', 'string', 'min:10'];
            $rules['shipping_destination'] = ['nullable', 'string'];
            $rules['courier'] = ['required', 'string'];
        }

        $validated = $request->validate($rules);

        $channel = PaymentChannel::with('paymentGateway')
            ->where('id', $validated['payment_channel_id'])
            ->where('is_active', true)
            ->whereHas('paymentGateway', fn ($q) => $q->where('is_active', true))
            ->firstOrFail();

        $couponCode = $validated['coupon_code'] ?? session(HybridCartService::SESSION_COUPON_KEY);
        $coupon = $cart->findValidCoupon($couponCode);

        $normalizedPhone = PhoneNormalizer::normalize($validated['phone'] ?? null);
        if ($mustRequirePhone && blank($normalizedPhone)) {
            return redirect()->route('checkout.index')
                ->withInput()
                ->withErrors(['phone' => 'Masukkan nomor WhatsApp aktif yang valid (contoh: 081234567890).']);
        }

        $buyerCandidate = $isGuest
            ? (
                ($normalizedPhone ? User::where('phone', $normalizedPhone)->first() : null)
                ?? User::where('email', strtolower(trim($validated['email'])))->first()
            )
            : Auth::user();

        $cartProductIds = collect($items)->pluck('product_id')->unique()->all();
        $hasAlumniOnlyProduct = Product::whereIn('id', $cartProductIds)
            ->where('is_alumni_only', true)
            ->exists();

        if ($hasAlumniOnlyProduct && (! $buyerCandidate || ! $buyerCandidate->isAlumni())) {
            return redirect()->route('checkout.index')
                ->with('error', 'Keranjang Anda berisi produk Eksklusif Alumni yang hanya dapat dibeli oleh Alumni MIQANS.');
        }

        if ($coupon && ! $cart->isCouponEligibleForUser($coupon, $buyerCandidate)) {
            session()->forget(HybridCartService::SESSION_COUPON_KEY);

            return redirect()->route('checkout.index')
                ->with('error', 'Kupon ini khusus untuk Alumni MIQANS.');
        }

        $subtotal = $cart->subtotal();
        $discountAmount = $cart->calculateDiscount($subtotal, $coupon);

        $selectedDestination = $hasMerchandise ? (string) ($validated['shipping_destination'] ?? 'bandung') : null;
        $selectedCourier = $hasMerchandise ? ($validated['courier'] ?? 'JNE REG') : null;
        $shippingCost = $hasMerchandise
            ? $shipping->resolveCourierCost((string) $selectedCourier, $cart->totalWeightGrams(), $selectedDestination)
            : 0.0;

        $grandTotal = max(0.0, ($subtotal - $discountAmount) + $shippingCost);

        $transaction = DB::transaction(function () use (
            $request,
            $isGuest,
            $validated,
            $items,
            $coupon,
            $subtotal,
            $discountAmount,
            $shippingCost,
            $grandTotal,
            $hasMerchandise,
            $selectedCourier,
            $channel,
            $gatewayManager,
            $normalizedPhone
        ) {
            /** @var User $user */
            if ($isGuest) {
                $user = ($normalizedPhone ? User::where('phone', $normalizedPhone)->first() : null)
                    ?? User::where('email', strtolower(trim($validated['email'])))->first();

                if (! $user) {
                    $user = User::create([
                        'name' => $validated['name'],
                        'email' => strtolower(trim($validated['email'])),
                        'phone' => $normalizedPhone,
                        'password' => Hash::make($validated['password']),
                    ]);
                } elseif ($normalizedPhone && blank($user->phone)) {
                    $user->update(['phone' => $normalizedPhone]);
                }

                Role::firstOrCreate(['name' => 'miqans', 'guard_name' => 'web']);
                if (! $user->hasRole('miqans')) {
                    $user->assignRole('miqans');
                }

                Auth::login($user);
            } else {
                $user = Auth::user();
                if ($normalizedPhone && blank($user->phone)) {
                    $user->update(['phone' => $normalizedPhone]);
                }
            }

            $attribution = app(AffiliateCommissionService::class)->resolveAttributionFromRequest($request, $user);

            $order = Order::create([
                'order_number' => 'ORD-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6)),
                'user_id' => $user->id,
                'referred_by_user_id' => $attribution['referrer']?->id,
                'affiliate_profile_id' => $attribution['affiliate_profile_id'],
                'referral_code' => $attribution['referral_code'],
                'coupon_id' => $coupon?->id,
                'subtotal' => $subtotal,
                'discount_amount' => $discountAmount,
                'shipping_cost' => $shippingCost,
                'grand_total' => $grandTotal,
                'payment_status' => 'pending',
                'fulfillment_status' => $hasMerchandise ? 'unfulfilled' : 'not_required',
                'shipping_address' => $hasMerchandise ? $validated['shipping_address'] : null,
                'courier' => $selectedCourier,
                'utm_source' => $attribution['utm_source'],
                'utm_medium' => $attribution['utm_medium'],
                'utm_campaign' => $attribution['utm_campaign'],
                'utm_content' => $attribution['utm_content'],
                'utm_term' => $attribution['utm_term'],
            ]);

            foreach ($items as $item) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $item['product_id'],
                    'product_variant_id' => $item['product_variant_id'],
                    'variant_name' => $item['variant_name'] ?? null,
                    'batch_id' => $item['batch_id'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'subtotal' => $item['subtotal'],
                    'payment_scheme' => $item['payment_scheme'] ?? 'full',
                ]);
            }

            $tx = $gatewayManager->createTransaction($order, $channel, $grandTotal);

            app(\App\Services\MiqansNotificationService::class)->notifyOrderCreated($order);

            return $tx;
        });

        $cart->clear();

        return redirect()->to($transaction->payment_url);
    }
}
