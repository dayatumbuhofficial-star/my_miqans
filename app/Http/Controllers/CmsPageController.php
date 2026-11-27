<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\PageSection;
use App\Models\PageWidget;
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

    /**
     * Render draft preview using transient form state (works for both Create and Edit).
     */
    public function previewDraft(Request $request): View
    {
        $draft = session('cms_page_draft_state', []);

        $page = new Page();
        $page->title = $draft['title'] ?? 'Pratinjau Halaman Baru';
        $page->slug = $draft['slug'] ?? 'draft-preview';
        $page->meta_title = $draft['meta_title'] ?? null;
        $page->meta_description = $draft['meta_description'] ?? null;
        $page->is_published = true;
        $page->is_homepage = (bool) ($draft['is_homepage'] ?? false);

        $sectionsCollection = collect();
        $sectionsData = $draft['sections'] ?? [];

        foreach ($sectionsData as $sIndex => $sData) {
            if (isset($sData['is_visible']) && ! $sData['is_visible']) {
                continue;
            }

            $section = new PageSection();
            $section->id = (int) ($sData['id'] ?? ($sIndex + 1));
            $section->name = $sData['name'] ?? 'Section ' . ($sIndex + 1);
            $section->background_style = $sData['background_style'] ?? 'white';
            $section->padding_size = $sData['padding_size'] ?? 'normal';
            $section->sort_order = (int) ($sData['sort_order'] ?? $sIndex);
            $section->is_visible = true;

            $widgetsCollection = collect();
            $widgetsData = $sData['widgets'] ?? [];

            foreach ($widgetsData as $wIndex => $wData) {
                if (isset($wData['is_visible']) && ! $wData['is_visible']) {
                    continue;
                }

                $widget = new PageWidget();
                $widget->id = (int) ($wData['id'] ?? ($wIndex + 1));
                $widget->type = $wData['type'] ?? 'rich_text';
                $widget->sort_order = (int) ($wData['sort_order'] ?? $wIndex);
                $widget->is_visible = true;
                $widget->settings = $wData['settings'] ?? [];

                $widgetsCollection->push($widget);
            }

            // Set relation mock
            $section->setRelation('visibleWidgets', $widgetsCollection);
            $sectionsCollection->push($section);
        }

        $page->setRelation('visibleSections', $sectionsCollection);

        return view('pages.show', compact('page'));
    }
}
