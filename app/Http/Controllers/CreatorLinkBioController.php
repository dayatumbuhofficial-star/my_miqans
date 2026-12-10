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
}
