<?php

namespace App\Services;

use App\Models\Page;
use App\Models\Product;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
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
     * Collect CMS pages + built-in system routes (for 3-way Smart Link Picker).
     *
     * @return array<string, string>
     */
    public function cmsAndSystemOptions(): array
    {
        $options = $this->cmsPageOptions();

        foreach ($this->systemOptions() as $url => $label) {
            if (! array_key_exists($url, $options)) {
                $options[$url] = $label;
            }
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
            '/products' => 'Halaman Sistem: Katalog Semua Produk (/products)',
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
     * Determine whether a URL points to a specific product detail page (/products/{slug}).
     */
    public static function isProductUrl(?string $url): bool
    {
        return filled($url) && preg_match('#^/products/[^/]+#i', (string) $url) === 1;
    }

    /**
     * Infer link_type ('internal' or 'external') with backward compatibility for legacy records.
     */
    public static function detectLinkType(?string $url, ?string $explicitType = null): string
    {
        if (in_array($explicitType, ['internal', 'external', 'cms_page', 'product'], true)) {
            return $explicitType;
        }

        return static::isExternalUrl($url) ? 'external' : 'internal';
    }

    /**
     * Infer 3-way link type ('cms_page', 'product', or 'external') with backward compatibility.
     */
    public static function detectThreeWayLinkType(?string $url, ?string $explicitType = null): string
    {
        if (in_array($explicitType, ['cms_page', 'product', 'external'], true)) {
            return $explicitType;
        }

        if ($explicitType === 'internal') {
            return static::isProductUrl($url) ? 'product' : 'cms_page';
        }

        if (static::isExternalUrl($url)) {
            return 'external';
        }

        if (static::isProductUrl($url)) {
            return 'product';
        }

        return 'cms_page';
    }

    /**
     * Resolve the final href URL from smart link fields with full backward compatibility (2-way & 3-way).
     */
    public static function resolveUrl(
        ?string $linkType,
        ?string $internalUrl,
        ?string $externalUrl,
        ?string $legacyUrl = null,
        string $default = '/',
        ?string $productUrl = null
    ): string {
        if ($linkType === 'product') {
            if (filled($productUrl)) {
                return (string) $productUrl;
            }

            if (filled($internalUrl) && static::isProductUrl($internalUrl)) {
                return (string) $internalUrl;
            }

            if (filled($legacyUrl)) {
                return (string) $legacyUrl;
            }

            return $default;
        }

        if ($linkType === 'cms_page' || $linkType === 'internal') {
            if (filled($internalUrl)) {
                return (string) $internalUrl;
            }

            if (filled($productUrl)) {
                return (string) $productUrl;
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

        if (filled($productUrl)) {
            return (string) $productUrl;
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
     * Resolve a URL directly from a widget settings or repeater item array.
     *
     * @param  array<string, mixed>  $data
     */
    public static function resolveFromSettings(
        array $data,
        string $prefix = '',
        ?string $legacyKey = null,
        string $default = '/'
    ): string {
        $typeKey = $prefix . 'link_type';
        $internalKey = $prefix . 'internal_url';
        $productKey = $prefix . 'product_url';
        $externalKey = $prefix . 'external_url';
        $fallbackLegacyKey = $legacyKey ?? ($prefix . 'url');

        return static::resolveUrl(
            isset($data[$typeKey]) ? (string) $data[$typeKey] : null,
            isset($data[$internalKey]) ? (string) $data[$internalKey] : null,
            isset($data[$externalKey]) ? (string) $data[$externalKey] : null,
            isset($data[$fallbackLegacyKey]) ? (string) $data[$fallbackLegacyKey] : null,
            $default,
            isset($data[$productKey]) ? (string) $data[$productKey] : null,
        );
    }

    /**
     * Reusable 3-way Smart Link Picker fields for Filament Page Builder forms.
     * Supports:
     *  - cms_page: Halaman CMS / Sistem (/p/{slug}, /miqans/login, /creator/login, /products, etc.)
     *  - product: Produk Spesifik (/products/{slug})
     *  - external: URL Eksternal / WhatsApp (https://...)
     *
     * @return array<int, \Filament\Forms\Components\Component>
     */
    public static function smartLinkFields(
        string $fieldPrefix = '',
        string $labelPrefix = '',
        ?string $defaultInternal = '/miqans/login',
        bool $required = false,
        ?string $legacyField = null
    ): array {
        $typeField = $fieldPrefix . 'link_type';
        $internalField = $fieldPrefix . 'internal_url';
        $productField = $fieldPrefix . 'product_url';
        $externalField = $fieldPrefix . 'external_url';
        $legacy = $legacyField ?? ($fieldPrefix . 'url');
        $suffix = filled($labelPrefix) ? ' ' . trim($labelPrefix) : '';

        $resolveCurrentType = static function ($get) use ($typeField, $internalField, $legacy): string {
            $rawType = $get($typeField);
            $fallbackUrl = $get($internalField) ?: $get($legacy);

            return static::detectThreeWayLinkType(
                filled($fallbackUrl) ? (string) $fallbackUrl : null,
                filled($rawType) ? (string) $rawType : null
            );
        };

        return [
            Select::make($typeField)
                ->label('Tujuan Link' . $suffix)
                ->options([
                    'cms_page' => 'Halaman CMS / Sistem',
                    'product' => 'Produk Spesifik',
                    'external' => 'URL Eksternal / WhatsApp',
                ])
                ->default('cms_page')
                ->live()
                ->required($required)
                ->afterStateHydrated(function ($component, $state, $get) use ($internalField, $legacy): void {
                    $fallbackUrl = $get($internalField) ?: $get($legacy);
                    $detected = static::detectThreeWayLinkType(
                        filled($fallbackUrl) ? (string) $fallbackUrl : null,
                        filled($state) ? (string) $state : null
                    );
                    if ($state !== $detected) {
                        $component->state($detected);
                    }
                }),

            Select::make($internalField)
                ->label('Pilih Halaman CMS / Sistem' . $suffix)
                ->options(fn (): array => app(self::class)->cmsAndSystemOptions())
                ->searchable()
                ->preload()
                ->default($defaultInternal)
                ->visible(fn ($get): bool => $resolveCurrentType($get) === 'cms_page')
                ->required(fn ($get): bool => $required && $resolveCurrentType($get) === 'cms_page')
                ->afterStateHydrated(function ($component, $state, $get) use ($legacy): void {
                    if (blank($state)) {
                        $fallback = $get($legacy);
                        if (filled($fallback) && ! static::isExternalUrl((string) $fallback) && ! static::isProductUrl((string) $fallback)) {
                            $component->state((string) $fallback);
                        }
                    }
                }),

            Select::make($productField)
                ->label('Pilih Produk Spesifik' . $suffix)
                ->options(fn (): array => app(self::class)->productOptions())
                ->searchable()
                ->preload()
                ->visible(fn ($get): bool => $resolveCurrentType($get) === 'product')
                ->required(fn ($get): bool => $required && $resolveCurrentType($get) === 'product')
                ->afterStateHydrated(function ($component, $state, $get) use ($internalField, $legacy): void {
                    if (blank($state)) {
                        $fallback = $get($internalField) ?: $get($legacy);
                        if (filled($fallback) && static::isProductUrl((string) $fallback)) {
                            $component->state((string) $fallback);
                        }
                    }
                }),

            TextInput::make($externalField)
                ->label('URL Eksternal / WhatsApp' . $suffix)
                ->placeholder('https://wa.me/628... atau https://...')
                ->visible(fn ($get): bool => $resolveCurrentType($get) === 'external')
                ->required(fn ($get): bool => $required && $resolveCurrentType($get) === 'external')
                ->afterStateHydrated(function ($component, $state, $get) use ($legacy): void {
                    if (blank($state)) {
                        $fallback = $get($legacy);
                        if (filled($fallback) && static::isExternalUrl((string) $fallback)) {
                            $component->state((string) $fallback);
                        }
                    }
                }),
        ];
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
            '/',
            isset($item['product_url']) ? (string) $item['product_url'] : null,
        );

        return $item;
    }
}
