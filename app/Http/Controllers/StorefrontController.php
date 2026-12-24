<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\Cart\HybridCartService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class StorefrontController extends Controller
{
    /**
     * Display the public MIQANS Storefront & Hybrid Catalog.
     */
    public function index(Request $request, HybridCartService $cart): View
    {
        $cart->captureUtm($request);

        $activeType = $request->query('type');
        $isProductsCatalogRoute = $request->routeIs('storefront.products') || trim($request->path(), '/') === 'products';

        // If there is an active homepage created via CMS Page Builder on '/' and no specific category/search filter, render CMS Homepage!
        if (! $isProductsCatalogRoute && ! $activeType && ! $request->has('search')) {
            $homePage = \App\Models\Page::where('is_homepage', true)
                ->where('is_published', true)
                ->with(['visibleSections.visibleWidgets'])
                ->first();

            if ($homePage) {
                return view('pages.show', [
                    'page' => $homePage,
                    'cartCount' => $cart->count(),
                ]);
            }
        }

        $productsQuery = Product::with([
            'creator',
            'category',
            'variants' => fn ($q) => $q->where('is_active', true),
            'batches' => fn ($q) => $q->whereIn('status', ['open', 'ongoing'])->where('is_open_registration', true),
        ])
            ->withCount('learningSessions')
            ->where('is_active', true)
            ->where('approval_status', 'approved')
            ->latest();

        if ($activeType === 'batch_class') {
            $productsQuery->where('type', 'batch_class')
                ->whereHas('batches', fn ($q) => $q->whereIn('status', ['open', 'ongoing'])->where('is_open_registration', true));
        } elseif (in_array($activeType, ['short_class', 'digital_product', 'merchandise'], true)) {
            $productsQuery->where('type', $activeType);
        } else {
            // Intensive Class is rendered in the dedicated top showcase; keep retail grid focused or open batches only
            $productsQuery->where('type', '!=', 'batch_class');
        }

        $products = $productsQuery->get();

        return view('storefront.index', [
            'products' => $products,
            'activeType' => $activeType,
            'cartCount' => $cart->count(),
        ]);
    }

    /**
     * Display a single product's detail page (Batch Class, Short Class, or Merchandise).
     */
    public function show(Request $request, string $slug, HybridCartService $cart): View
    {
        $cart->captureUtm($request);

        $product = Product::with([
            'creator',
            'category',
            'learningSessions.materials',
            'batches' => fn ($q) => $q->whereIn('status', ['open', 'ongoing'])->orderBy('start_date'),
            'variants' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')->orderBy('id'),
            'activeVariants',
        ])
            ->where('slug', $slug)
            ->where('is_active', true)
            ->where('approval_status', 'approved')
            ->firstOrFail();

        $soldCount = (int) \App\Models\OrderItem::where('product_id', $product->id)
            ->whereHas('order', fn ($q) => $q->where('payment_status', 'paid'))
            ->sum('quantity');

        $relatedProducts = Product::with(['creator', 'category', 'activeVariants'])
            ->where('id', '!=', $product->id)
            ->where('is_active', true)
            ->where('approval_status', 'approved')
            ->orderByRaw('CASE WHEN type = ? THEN 0 ELSE 1 END', [$product->type])
            ->latest()
            ->limit(4)
            ->get();

        $creatorPage = null;
        $creatorProductsCount = 0;
        if ($product->creator_id && $product->creator) {
            $creatorPage = \App\Models\CreatorPage::ensureForUser($product->creator);
            $creatorProductsCount = Product::where('creator_id', $product->creator_id)
                ->where('is_active', true)
                ->where('approval_status', 'approved')
                ->count();
        }

        return view('storefront.show', [
            'product' => $product,
            'soldCount' => $soldCount,
            'relatedProducts' => $relatedProducts,
            'creatorPage' => $creatorPage,
            'creatorProductsCount' => $creatorProductsCount,
            'cartCount' => $cart->count(),
        ]);
    }
}
