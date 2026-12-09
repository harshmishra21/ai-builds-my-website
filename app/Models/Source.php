<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Source extends Model
{
    use HasFactory;

    public const TYPE_FILE = 'file';
    public const TYPE_LINK = 'link';
    public const TYPE_SEARCH = 'search';
    public const TYPE_MANUAL = 'manual';
    public const TYPE_USER_PASTED = 'user_pasted';

    public const STATUS_QUEUED = 'queued';
    public const STATUS_RUNNING = 'running';
    public const STATUS_DONE = 'done';
    public const STATUS_BLOCKED = 'blocked';
    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'business_id',
        'type',
        'label',
        'url',
        'original_filename',
        'mime_type',
        'path',
        'file_hash',
        'status',
        'error_message',
        'raw_text',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'meta' => 'array',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function facts(): HasMany
    {
        return $this->hasMany(Fact::class);
    }

    public function displayName(): string
    {
        if ($this->label) {
            return $this->label;
        }
        if ($this->original_filename) {
            return $this->original_filename;
        }
        if ($this->url) {
            return parse_url($this->url, PHP_URL_HOST) ?: $this->url;
        }

        return ucfirst(str_replace('_', ' ', $this->type));
    }
}
