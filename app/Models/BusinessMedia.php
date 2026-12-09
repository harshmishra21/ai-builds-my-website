<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class BusinessMedia extends Model
{
    use HasFactory;

    protected $table = 'business_media';

    protected $fillable = [
        'business_id',
        'source_id',
        'path',
        'alt_text',
        'sort_order',
        'is_approved',
    ];

    protected function casts(): array
    {
        return [
            'is_approved' => 'boolean',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(Source::class);
    }

    public function publicUrl(): string
    {
        return Storage::disk('public')->url($this->path);
    }
}
