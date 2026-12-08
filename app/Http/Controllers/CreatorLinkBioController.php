<?php

namespace App\Http\Controllers;

use App\Models\CreatorPage;
use App\Models\CreatorPixel;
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

        return view('creator.link-bio', [
            'page' => $page,
            'creatorPixels' => $creatorPixels,
        ]);
    }
}
