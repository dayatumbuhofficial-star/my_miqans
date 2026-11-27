<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CmsPageController extends Controller
{
    /**
     * Display public landing page by slug (/p/{slug}).
     */
    public function show(string $slug, Request $request): View
    {
        // Capture UTM parameters if present in request for advertising tracking
        if ($request->hasAny(['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'])) {
            session([
                'utm_source' => $request->query('utm_source'),
                'utm_medium' => $request->query('utm_medium'),
                'utm_campaign' => $request->query('utm_campaign'),
                'utm_term' => $request->query('utm_term'),
                'utm_content' => $request->query('utm_content'),
            ]);
        }

        $page = Page::where('slug', $slug)
            ->where('is_published', true)
            ->with(['visibleSections.visibleWidgets'])
            ->firstOrFail();

        return view('pages.show', compact('page'));
    }

    /**
     * Preview page inside backend admin panel (/admin/pages/{page}/preview).
     * Accessible by internal users (super_admin, admin_internal, marketing).
     */
    public function preview(Page $page): View
    {
        $page->load(['sections.widgets']);

        return view('pages.show', compact('page'));
    }
}
