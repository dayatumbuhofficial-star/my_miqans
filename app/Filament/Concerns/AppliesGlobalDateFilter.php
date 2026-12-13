<?php

namespace App\Filament\Concerns;

use App\Support\AdminDateFilter;
use Illuminate\Database\Eloquent\Builder;

trait AppliesGlobalDateFilter
{
    protected static function globalDateFilterColumn(): string
    {
        return 'created_at';
    }

    protected static function globalDateFilterIsDateOnly(): bool
    {
        return false;
    }

    protected static function globalDateFilterPageKey(): string
    {
        if (method_exists(static::class, 'getSlug')) {
            return trim((string) static::getSlug(), '/');
        }

        return AdminDateFilter::resolvePageKey();
    }

    public static function getEloquentQuery(): Builder
    {
        return AdminDateFilter::applyCurrentToQuery(
            parent::getEloquentQuery(),
            static::globalDateFilterColumn(),
            static::globalDateFilterIsDateOnly(),
            static::globalDateFilterPageKey(),
        );
    }
}
