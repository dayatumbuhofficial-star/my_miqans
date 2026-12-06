<?php

namespace App\Services;

use App\Models\Page;
use App\Models\Product;
use Illuminate\Support\Facades\Schema;
use Throwable;

class InternalLinkOptionsService
{
    /**
     * Collect all available internal page destinations as dropdown options [url => label].
     *
     * @return array<string, string>
     */
    public function options(): array
    {
        $options = $this->systemOptions();

        foreach ($this->cmsPageOptions() as $url => $label) {
            $options[$url] = $label;
        }

        foreach ($this->productOptions() as $url => $label) {
            $options[$url] = $label;
        }

        return $options;
    }

    /**
     * Built-in system routes.
     *
     * @return array<string, string>
     */
    public function systemOptions(): array
    {
        return [
            '/' => 'Halaman Sistem: Beranda (/)',
            '/?type=batch_class' => 'Halaman Sistem: Katalog Kelas Full Stack (/?type=batch_class)',
            '/?type=short_class' => 'Halaman Sistem: Katalog Short Class (/?type=short_class)',
            '/?type=digital_product' => 'Halaman Sistem: Katalog Produk Digital (/?type=digital_product)',
            '/?type=merchandise' => 'Halaman Sistem: Katalog Produk Fisik (/?type=merchandise)',
            '/cart' => 'Halaman Sistem: Keranjang Belanja (/cart)',
            '/miqans/login' => 'Halaman Gabung / Login (MIQANS & Kreator) (/miqans/login)',
            '/creator/login' => 'Halaman Login Khusus Kreator / Tutor (/creator/login)',
            '/miqans' => 'Portal MIQANS (/miqans)',
            '/creator' => 'Creator Center (/creator)',
            '/miqans/register' => 'Halaman Sistem: Daftar MIQANS (/miqans/register)',
            '/creator/register' => 'Halaman Sistem: Daftar Kreator / Tutor (/creator/register)',
        ];
    }

    /**
     * All published CMS pages.
     *
     * @return array<string, string>
     */
    public function cmsPageOptions(): array
    {
        try {
            if (! Schema::hasTable('pages')) {
                return [];
            }

            $options = [];
            $pages = Page::published()
                ->orderByDesc('is_homepage')
                ->orderBy('title')
                ->get(['title', 'slug', 'is_homepage']);

            foreach ($pages as $page) {
                $url = $page->is_homepage ? '/' : '/p/' . $page->slug;
                $options[$url] = "Halaman CMS: {$page->title} ({$url})";
            }

            return $options;
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * All active products.
     *
     * @return array<string, string>
     */
    public function productOptions(): array
    {
        try {
            if (! Schema::hasTable('products')) {
                return [];
            }

            $options = [];
            $products = Product::active()
                ->orderBy('name')
                ->get(['name', 'slug']);

            foreach ($products as $product) {
                $url = '/products/' . $product->slug;
                $options[$url] = "Produk: {$product->name} ({$url})";
            }

            return $options;
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * Determine whether a URL points to an external origin.
     */
    public static function isExternalUrl(?string $url): bool
    {
        return filled($url) && preg_match('#^https?://#i', (string) $url) === 1;
    }

    /**
     * Infer link_type ('internal' or 'external') with backward compatibility for legacy records.
     */
    public static function detectLinkType(?string $url, ?string $explicitType = null): string
    {
        if (in_array($explicitType, ['internal', 'external'], true)) {
            return $explicitType;
        }

        return static::isExternalUrl($url) ? 'external' : 'internal';
    }

    /**
     * Resolve the final href URL from smart link fields with full backward compatibility.
     */
    public static function resolveUrl(
        ?string $linkType,
        ?string $internalUrl,
        ?string $externalUrl,
        ?string $legacyUrl = null,
        string $default = '/'
    ): string {
        if ($linkType === 'internal') {
            if (filled($internalUrl)) {
                return (string) $internalUrl;
            }

            if (filled($legacyUrl)) {
                return (string) $legacyUrl;
            }

            return $default;
        }

        if ($linkType === 'external') {
            if (filled($externalUrl)) {
                return (string) $externalUrl;
            }

            if (filled($legacyUrl)) {
                return (string) $legacyUrl;
            }

            return $default;
        }

        if (filled($legacyUrl)) {
            return (string) $legacyUrl;
        }

        if (filled($internalUrl)) {
            return (string) $internalUrl;
        }

        if (filled($externalUrl)) {
            return (string) $externalUrl;
        }

        return $default;
    }

    /**
     * Hydrate a link array item for Filament form editing (adds link_type, internal_url, external_url from legacy url).
     *
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    public static function hydrateLinkItem(array $item): array
    {
        $legacyUrl = isset($item['url']) ? (string) $item['url'] : null;
        $linkType = static::detectLinkType($legacyUrl, isset($item['link_type']) ? (string) $item['link_type'] : null);

        $item['link_type'] = $linkType;

        if ($linkType === 'internal' && empty($item['internal_url']) && filled($legacyUrl)) {
            $item['internal_url'] = $legacyUrl;
        }

        if ($linkType === 'external' && empty($item['external_url']) && filled($legacyUrl)) {
            $item['external_url'] = $legacyUrl;
        }

        return $item;
    }

    /**
     * Dehydrate a link array item before persisting so 'url' always reflects the active smart link choice.
     *
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    public static function dehydrateLinkItem(array $item): array
    {
        $linkType = static::detectLinkType(
            isset($item['url']) ? (string) $item['url'] : null,
            isset($item['link_type']) ? (string) $item['link_type'] : null
        );

        $item['link_type'] = $linkType;
        $item['url'] = static::resolveUrl(
            $linkType,
            isset($item['internal_url']) ? (string) $item['internal_url'] : null,
            isset($item['external_url']) ? (string) $item['external_url'] : null,
            isset($item['url']) ? (string) $item['url'] : null,
            '/'
        );

        return $item;
    }
}
