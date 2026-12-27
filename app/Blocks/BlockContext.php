<?php

namespace App\Blocks;

use App\Models\Client;
use App\Models\Media;
use App\Models\Product;
use App\Models\Service;
use App\Models\Work;
use Illuminate\Support\Collection;

/**
 * Lazy, memoised access to the tables blocks read from, so a page with
 * several list blocks queries each table once.
 */
class BlockContext
{
    /** @var array<string, mixed> */
    private array $memo = [];

    /** @return Collection<int, array<string, mixed>> */
    public function products(): Collection
    {
        return $this->memo['products'] ??= Product::visible()->ordered()->with('image')->get()
            ->map(fn (Product $p) => [
                'slug' => $p->slug,
                'name' => $p->name,
                'name_latin' => $p->name_latin,
                'icon' => $p->icon,
                'glow' => $p->glow,
                'card_summary' => $p->card_summary,
                'list_summary' => $p->list_summary,
                'href' => $p->href(),
                'external' => $p->hasExternalUrl(),
                'image' => self::image($p->image),
            ]);
    }

    /** @return Collection<int, array<string, mixed>> */
    public function services(): Collection
    {
        return $this->memo['services'] ??= Service::visible()->ordered()->get()
            ->map(fn (Service $s) => [
                'slug' => $s->slug,
                'name' => $s->name,
                'summary' => $s->summary,
                'bullets' => $s->bullets ?? [],
                'art' => $s->art,
            ]);
    }

    /** @return Collection<int, array<string, mixed>> */
    public function works(): Collection
    {
        return $this->memo['works'] ??= Work::visible()->ordered()->with('image')->get()
            ->map(fn (Work $w) => [
                'title' => $w->title,
                'type' => $w->type,
                'description' => $w->description,
                'url' => $w->url,
                'image' => self::image($w->image),
            ]);
    }

    /** @return Collection<int, array<string, mixed>> */
    public function clients(): Collection
    {
        return $this->memo['clients'] ??= Client::visible()->ordered()->with('logo')->get()
            ->map(fn (Client $c) => [
                'name' => $c->name,
                'url' => $c->url,
                'logo' => self::image($c->logo),
            ]);
    }

    /**
     * Options of the contact form's "product or service" select: products first, then services.
     *
     * @return array<int, array{value: string, label: string}>
     */
    public function productsAndServices(): array
    {
        return $this->products()->map(fn ($p) => ['value' => $p['slug'], 'label' => $p['name']])
            ->concat($this->services()->map(fn ($s) => ['value' => $s['slug'], 'label' => $s['name']]))
            ->values()
            ->all();
    }

    /** @return array{url: string, alt: string}|null */
    public function mediaById(mixed $id): ?array
    {
        if (! is_numeric($id)) {
            return null;
        }

        $this->memo['media'] ??= [];

        return $this->memo['media'][$id] ??= self::image(Media::find($id));
    }

    /** @return array{url: string, alt: string}|null */
    public static function image(?Media $media): ?array
    {
        return $media ? ['url' => $media->url(), 'alt' => (string) $media->alt] : null;
    }
}
