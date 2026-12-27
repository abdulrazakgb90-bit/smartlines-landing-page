<?php

namespace App\Models;

use App\Enums\PostStatus;
use App\Models\Concerns\HasSeoMeta;
use App\Support\HtmlSanitizer;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * @property PostStatus $status
 * @property Carbon|null $published_at
 */
#[Fillable(['author_id', 'category_id', 'cover_id', 'title', 'slug', 'excerpt', 'body', 'status', 'published_at'])]
class Post extends Model
{
    use HasSeoMeta;

    protected function casts(): array
    {
        return ['status' => PostStatus::class, 'published_at' => 'datetime'];
    }

    /** Whatever writes the body (the admin form, a seeder, tinker), it is stored sanitised. */
    protected function body(): Attribute
    {
        return Attribute::set(fn (?string $value) => $value === null ? null : HtmlSanitizer::clean($value));
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function cover(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'cover_id');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    /** Live now: published, or scheduled and its time has come. A draft is never live. */
    public function scopeLive(Builder $query): void
    {
        $query->whereIn('status', [PostStatus::Published, PostStatus::Scheduled])
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function isLive(): bool
    {
        return $this->status !== PostStatus::Draft
            && $this->published_at !== null
            && $this->published_at->lte(now());
    }

    /** What the team sees: a scheduled post whose time has passed is simply published. */
    public function effectiveStatus(): PostStatus
    {
        return $this->status === PostStatus::Scheduled && $this->isLive() ? PostStatus::Published : $this->status;
    }
}
