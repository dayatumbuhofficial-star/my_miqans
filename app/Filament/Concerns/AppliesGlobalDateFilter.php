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

    public static function getEloquentQuery(): Builder
    {
        return AdminDateFilter::applyCurrentToQuery(
            parent::getEloquentQuery(),
            static::globalDateFilterColumn(),
            static::globalDateFilterIsDateOnly(),
        );
    }
}
