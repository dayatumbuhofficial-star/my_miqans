<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AlumniProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'graduation_batch',
        'profession',
        'city',
        'bio',
        'instagram_url',
        'linkedin_url',
        'is_directory_visible',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'is_directory_visible' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
