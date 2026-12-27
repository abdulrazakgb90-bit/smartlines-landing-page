<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * @property array<int, array{width: int, height: int, path: string, size: int}>|null $variants
 */
#[Fillable(['disk', 'path', 'filename', 'mime_type', 'size', 'width', 'height', 'alt', 'variants', 'uploaded_by'])]
class Media extends Model
{
    protected $table = 'media';

    protected function casts(): array
    {
        return ['variants' => 'array', 'size' => 'integer', 'width' => 'integer', 'height' => 'integer'];
    }

    public function url(): string
    {
        return Storage::disk($this->disk)->url($this->path);
    }

    /** `url 320w, url 640w, ...` for responsive images. */
    public function srcset(): string
    {
        $disk = Storage::disk($this->disk);

        return implode(', ', array_map(
            fn (array $v) => $disk->url($v['path']).' '.$v['width'].'w',
            $this->variants ?? [],
        ));
    }

    /**
     * Adds `usage_total` to each row in one query, so a list of images does not run four
     * count queries per image (use together with usageCount()).
     *
     * @param  Builder<Media>  $query
     */
    public function scopeWithUsage(Builder $query): void
    {
        $query->select('media.*')->selectRaw(
            '((select count(*) from products where products.image_id = media.id)'
            .' + (select count(*) from works where works.image_id = media.id)'
            .' + (select count(*) from clients where clients.logo_id = media.id)'
            .' + (select count(*) from posts where posts.cover_id = media.id)) as usage_total',
        );
    }

    /** Records that still point at this image (deleting it would blank them on the site). */
    public function usageCount(): int
    {
        if (isset($this->attributes['usage_total'])) {
            return (int) $this->attributes['usage_total'];
        }

        return Product::where('image_id', $this->id)->count()
            + Work::where('image_id', $this->id)->count()
            + Client::where('logo_id', $this->id)->count()
            + Post::where('cover_id', $this->id)->count();
    }

    /** @return BelongsTo<User, $this> */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
