<?php

namespace App\Http\Controllers;

use App\Models\CreatorPage;
use App\Models\CreatorPixel;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CreatorLinkBioController extends Controller
{
    /**
     * Render public Creator Link Bio landing page (/@{slug} or /c/{slug}).
     */
    public function show(string $slug, Request $request): View
    {
        $page = CreatorPage::query()
            ->where('slug', $slug)
            ->where('is_published', true)
            ->with([
                'user',
                'activeBlocks.product.variants',
                'activeBlocks.product.category',
            ])
            ->firstOrFail();

        // Increment views_count safely once per session per creator page
        $sessionKey = 'creator_bio_viewed_' . $page->id;
        if (! $request->session()->has($sessionKey)) {
            $page->increment('views_count');
            $request->session()->put($sessionKey, true);
        }

        // Load active Creator Tracking Pixels for this creator
        $creatorPixels = CreatorPixel::activeForCreatorIds([$page->user_id]);

        // Load all active approved digital products owned by this creator for the Full Store Catalog
        $creatorProducts = Product::query()
            ->with(['category', 'activeVariants'])
            ->withCount('learningSessions')
            ->where('creator_id', $page->user_id)
            ->where('type', 'digital_product')
            ->where('is_active', true)
            ->where('approval_status', 'approved')
            ->latest()
            ->get();

        return view('creator.link-bio', [
            'page' => $page,
            'creatorPixels' => $creatorPixels,
            'creatorProducts' => $creatorProducts,
        ]);
    }

    /**
     * Render public Creator Marketplace Storefront (/toko/{slug}).
     */
    public function showShop(string $slug, Request $request): View
    {
        $page = CreatorPage::query()
            ->where('slug', $slug)
            ->where('is_published', true)
            ->with('user')
            ->firstOrFail();

        $sessionKey = 'creator_shop_viewed_' . $page->id;
        if (! $request->session()->has($sessionKey)) {
            $page->increment('views_count');
            $request->session()->put($sessionKey, true);
        }

        $creatorPixels = CreatorPixel::activeForCreatorIds([$page->user_id]);

        $featuredIds = is_array($page->shop_featured_product_ids)
            ? array_values(array_filter(array_map('intval', $page->shop_featured_product_ids)))
            : [];

        $products = Product::query()
            ->with(['category', 'activeVariants'])
            ->withCount('learningSessions')
            ->where('creator_id', $page->user_id)
            ->where('type', 'digital_product')
            ->where('is_active', true)
            ->where('approval_status', 'approved')
            ->latest()
            ->get();

        // Compute paid sales per product for "Terlaris" sorting & Total Siswa stat
        $salesByProduct = \App\Models\OrderItem::query()
            ->whereIn('product_id', $products->pluck('id'))
            ->whereHas('order', fn ($q) => $q->where('payment_status', 'paid'))
            ->selectRaw('product_id, SUM(quantity) as sold_qty')
            ->groupBy('product_id')
            ->pluck('sold_qty', 'product_id')
            ->all();

        $totalStudents = (int) array_sum($salesByProduct);

        // Put featured products first
        $sortedProducts = $products->sortByDesc(function (Product $p) use ($featuredIds): int {
            return in_array($p->id, $featuredIds, true) ? 1 : 0;
        })->values();

        return view('creator.shop', [
            'page' => $page,
            'creatorPixels' => $creatorPixels,
            'products' => $sortedProducts,
            'salesByProduct' => $salesByProduct,
            'featuredIds' => $featuredIds,
            'totalStudents' => $totalStudents,
        ]);
    }
}
