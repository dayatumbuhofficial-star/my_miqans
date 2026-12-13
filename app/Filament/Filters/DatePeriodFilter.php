<?php

namespace App\Filament\Filters;

use App\Support\AdminDateFilter;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Tables\Filters\Filter;
use Illuminate\Database\Eloquent\Builder;

class DatePeriodFilter
{
    public static function make(
        string $column = 'created_at',
        ?string $label = 'Periode Tanggal',
        bool $isDateOnly = false,
        string $name = 'date_period',
    ): Filter {
        return Filter::make($name)
            ->label($label ?? 'Periode Tanggal')
            ->columns(2)
            ->form([
                Select::make('preset')
                    ->label($label ?? 'Periode Tanggal')
                    ->options(AdminDateFilter::presetOptions())
                    ->default(AdminDateFilter::PRESET_ALL)
                    ->selectablePlaceholder(false)
                    ->live()
                    ->columnSpanFull(),
                Select::make('from_month')
                    ->label('Dari Bulan')
                    ->options(AdminDateFilter::monthOptions())
                    ->default((int) now()->month)
                    ->visible(fn (Get $get): bool => $get('preset') === AdminDateFilter::PRESET_MTM),
                Select::make('from_year')
                    ->label('Dari Tahun')
                    ->options(AdminDateFilter::yearOptions())
                    ->default((int) now()->year)
                    ->visible(fn (Get $get): bool => $get('preset') === AdminDateFilter::PRESET_MTM),
                Select::make('to_month')
                    ->label('Sampai Bulan')
                    ->options(AdminDateFilter::monthOptions())
                    ->default((int) now()->month)
                    ->visible(fn (Get $get): bool => $get('preset') === AdminDateFilter::PRESET_MTM),
                Select::make('to_year')
                    ->label('Sampai Tahun')
                    ->options(AdminDateFilter::yearOptions())
                    ->default((int) now()->year)
                    ->visible(fn (Get $get): bool => $get('preset') === AdminDateFilter::PRESET_MTM),
                DatePicker::make('date_from')
                    ->label('Dari Tanggal')
                    ->visible(fn (Get $get): bool => $get('preset') === AdminDateFilter::PRESET_D2D),
                DatePicker::make('date_until')
                    ->label('Sampai Tanggal')
                    ->visible(fn (Get $get): bool => $get('preset') === AdminDateFilter::PRESET_D2D),
            ])
            ->query(function (Builder $query, array $data) use ($column, $isDateOnly): Builder {
                return AdminDateFilter::applyToQuery(
                    $query,
                    $column,
                    $data['preset'] ?? AdminDateFilter::PRESET_ALL,
                    $data,
                    $isDateOnly,
                );
            })
            ->indicateUsing(function (array $data): ?string {
                return AdminDateFilter::describe(
                    $data['preset'] ?? AdminDateFilter::PRESET_ALL,
                    $data,
                );
            });
    }
}
