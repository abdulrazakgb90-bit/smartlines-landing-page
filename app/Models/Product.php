<?php

namespace App\Models;

use App\Models\Concerns\HasSeoMeta;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A product with an optional external URL; without it the internal page is shown. */
#[Fillable(['slug', 'name', 'name_latin', 'icon', 'glow', 'card_summary', 'list_summary', 'external_url', 'image_id', 'draft_blocks', 'published_blocks', 'sort_order', 'is_visible'])]
class Product extends Model
{
    use HasSeoMeta;

    protected function casts(): array
    {
        return [
            'draft_blocks' => 'array',
            'published_blocks' => 'array',
            'sort_order' => 'integer',
            'is_visible' => 'boolean',
        ];
    }

    /** @return BelongsTo<Media, $this> */
    public function image(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'image_id');
    }

    public function hasExternalUrl(): bool
    {
        return filled($this->external_url);
    }

    /** Where a link to this product goes: its external site when set, otherwise its own page. */
    public function href(): string
    {
        return $this->hasExternalUrl() ? $this->external_url : '/products/'.$this->slug;
    }

    public function scopeVisible(Builder $query): void
    {
        $query->where('is_visible', true);
    }

    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('id');
    }
}
