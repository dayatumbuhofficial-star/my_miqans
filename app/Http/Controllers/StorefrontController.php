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

        // If there is an active homepage created via CMS Page Builder and no specific category filter, render CMS Homepage!
        if (! $activeType && ! $request->has('search')) {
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
            'batches' => fn ($q) => $q->whereIn('status', ['open', 'ongoing']),
        ])
            ->withCount('learningSessions')
            ->where('is_active', true)
            ->where('approval_status', 'approved')
            ->latest();

        if (in_array($activeType, ['batch_class', 'short_class', 'digital_product', 'merchandise'], true)) {
            $productsQuery->where('type', $activeType);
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
            'variants' => fn ($q) => $q->where('is_active', true)->orderBy('id'),
        ])
            ->where('slug', $slug)
            ->where('is_active', true)
            ->where('approval_status', 'approved')
            ->firstOrFail();

        return view('storefront.show', [
            'product' => $product,
            'cartCount' => $cart->count(),
        ]);
    }
}
