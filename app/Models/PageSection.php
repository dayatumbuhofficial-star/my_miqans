<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PageSection extends Model
{
    use HasFactory;

    protected $fillable = [
        'page_id',
        'name',
        'background_style',
        'padding_size',
        'sort_order',
        'is_visible',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_visible' => 'boolean',
        ];
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    public function widgets(): HasMany
    {
        return $this->hasMany(PageWidget::class)->orderBy('sort_order')->orderBy('id');
    }

    public function visibleWidgets(): HasMany
    {
        return $this->widgets()->where('is_visible', true);
    }
}
