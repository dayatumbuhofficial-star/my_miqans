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
                'miqa_utm_source' => $request->query('utm_source'),
                'miqa_utm_medium' => $request->query('utm_medium'),
                'miqa_utm_campaign' => $request->query('utm_campaign'),
                'miqa_utm_term' => $request->query('utm_term'),
                'miqa_utm_content' => $request->query('utm_content'),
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
        $draft = session('cms_page_draft_state');
        if (! is_array($draft)) {
            $draft = [];
        }

        $page = new Page();
        $page->title = ! empty($draft['title']) ? (string) $draft['title'] : 'Pratinjau Halaman Baru';
        $page->slug = ! empty($draft['slug']) ? (string) $draft['slug'] : 'draft-preview';
        $page->meta_title = $draft['meta_title'] ?? null;
        $page->meta_description = $draft['meta_description'] ?? null;
        $page->is_published = true;
        $page->is_homepage = (bool) ($draft['is_homepage'] ?? false);

        $sectionsCollection = collect();
        $sectionsData = isset($draft['sections']) && is_array($draft['sections']) ? array_values($draft['sections']) : [];

        foreach ($sectionsData as $sIndex => $sData) {
            if (! is_array($sData)) {
                continue;
            }

            if (isset($sData['is_visible']) && ! $sData['is_visible']) {
                continue;
            }

            $sectionNumber = $sIndex + 1;
            $section = new PageSection();
            $section->id = is_numeric($sData['id'] ?? null) ? (int) $sData['id'] : $sectionNumber;
            $section->name = ! empty($sData['name']) ? (string) $sData['name'] : 'Section ' . $sectionNumber;
            $section->background_style = ! empty($sData['background_style']) ? (string) $sData['background_style'] : 'white';
            $section->padding_size = ! empty($sData['padding_size']) ? (string) $sData['padding_size'] : 'normal';
            $section->sort_order = is_numeric($sData['sort_order'] ?? null) ? (int) $sData['sort_order'] : $sIndex;
            $section->is_visible = true;

            $widgetsCollection = collect();
            $widgetsData = isset($sData['widgets']) && is_array($sData['widgets']) ? array_values($sData['widgets']) : [];

            foreach ($widgetsData as $wIndex => $wData) {
                if (! is_array($wData)) {
                    continue;
                }

                if (isset($wData['is_visible']) && ! $wData['is_visible']) {
                    continue;
                }

                $widgetNumber = $wIndex + 1;
                $widget = new PageWidget();
                $widget->id = is_numeric($wData['id'] ?? null) ? (int) $wData['id'] : $widgetNumber;
                $widget->type = ! empty($wData['type']) ? (string) $wData['type'] : 'rich_text';
                $widget->sort_order = is_numeric($wData['sort_order'] ?? null) ? (int) $wData['sort_order'] : $wIndex;
                $widget->is_visible = true;
                $widget->settings = isset($wData['settings']) && is_array($wData['settings'])
                    ? $this->normalizeDraftSettings($wData['settings'])
                    : [];

                $widgetsCollection->push($widget);
            }

            // Set relation mock
            $section->setRelation('visibleWidgets', $widgetsCollection);
            $sectionsCollection->push($section);
        }

        $page->setRelation('visibleSections', $sectionsCollection);

        return view('pages.show', compact('page'));
    }

    /**
     * Normalize Filament repeater UUID-keyed arrays and transient file upload states for safe Live Preview rendering.
     *
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>
     */
    protected function normalizeDraftSettings(array $settings): array
    {
        $repeaterKeys = [
            'stats',
            'cards',
            'testimonials',
            'faqs',
            'buttons',
            'custom_fields',
            'plans',
            'mentors',
            'items',
        ];

        foreach ($repeaterKeys as $key) {
            if (isset($settings[$key]) && is_array($settings[$key])) {
                $settings[$key] = array_values(array_filter(
                    $settings[$key],
                    fn ($item) => is_array($item)
                ));
            }
        }

        // Flatten single FileUpload array state (Filament stores FileUpload as [uuid => path])
        foreach (['image'] as $fileKey) {
            if (isset($settings[$fileKey]) && is_array($settings[$fileKey])) {
                $first = reset($settings[$fileKey]);
                $settings[$fileKey] = is_string($first) ? $first : null;
            }
        }

        // Flatten nested image/photo fields inside repeaters
        foreach (['mentors' => 'photo', 'items' => 'image'] as $repKey => $imgKey) {
            if (isset($settings[$repKey]) && is_array($settings[$repKey])) {
                foreach ($settings[$repKey] as $idx => $item) {
                    if (is_array($item) && isset($item[$imgKey]) && is_array($item[$imgKey])) {
                        $first = reset($item[$imgKey]);
                        $settings[$repKey][$idx][$imgKey] = is_string($first) ? $first : null;
                    }
                }
            }
        }

        return $settings;
    }
}
