<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\MediaUpdateRequest;
use App\Http\Requests\Admin\MediaUploadRequest;
use App\Models\Media;
use App\Support\MediaStore;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

class MediaController extends AdminController
{
    public function index(Request $request): Response
    {
        $media = $this->search($request)->withUsage()->paginate(24)->withQueryString();

        return Inertia::render('admin/media/Index', [
            'media' => $this->paginated($media, fn (Media $m) => $this->payload($m)),
            'filters' => ['q' => (string) $request->query('q', '')],
        ]);
    }

    /** JSON list for the image picker used inside the product, work and client forms. */
    public function picker(Request $request): JsonResponse
    {
        $media = $this->search($request)->paginate(18)->withQueryString();

        return response()->json($this->paginated($media, fn (Media $m) => ['id' => $m->id, 'url' => self::thumb($m), 'alt' => $m->alt]));
    }

    public function store(MediaUploadRequest $request, MediaStore $store): RedirectResponse
    {
        $errors = [];

        foreach ($request->validated('items') as $i => $item) {
            try {
                $store->store($item['file'], $item['alt'], $request->user());
            } catch (RuntimeException $e) {
                $errors["items.{$i}.file"] = __('admin.media.'.($e->getMessage() === 'too_large_dimensions' ? 'too_large_dimensions' : 'unsupported'));
            }
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        $this->flash(__('admin.media.uploaded'));

        return to_route('admin.media.index');
    }

    public function update(MediaUpdateRequest $request, Media $media): RedirectResponse
    {
        $media->update($request->validated());
        $this->flash(__('admin.saved'));

        return back();
    }

    public function destroy(Media $media, MediaStore $store): RedirectResponse
    {
        if ($media->usageCount() > 0) {
            throw ValidationException::withMessages(['media' => __('admin.media.in_use', ['count' => $media->usageCount()])]);
        }

        $store->delete($media);
        $this->flash(__('admin.deleted'));

        return back();
    }

    /** @return array{id: int, url: string, alt: string|null}|null */
    public static function summary(?Media $media): ?array
    {
        return $media ? ['id' => $media->id, 'url' => self::thumb($media), 'alt' => $media->alt] : null;
    }

    private static function thumb(Media $media): string
    {
        foreach ($media->variants ?? [] as $variant) {
            if ($variant['width'] >= 320) {
                return Storage::disk($media->disk)->url($variant['path']);
            }
        }

        return $media->url();
    }

    /** @return array<string, mixed> */
    private function payload(Media $m): array
    {
        return [
            'id' => $m->id,
            'url' => self::thumb($m),
            'full_url' => $m->url(),
            'alt' => $m->alt,
            'filename' => $m->filename,
            'width' => $m->width,
            'height' => $m->height,
            'size' => $m->size,
            'used' => $m->usageCount(),
            'created_at' => $m->created_at?->toIso8601String(),
        ];
    }

    /** @return Builder<Media> */
    private function search(Request $request): Builder
    {
        $q = trim((string) $request->query('q', ''));
        $term = '%'.strtr($q, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';

        return Media::query()
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->whereRaw("alt LIKE ? ESCAPE '!'", [$term])->orWhereRaw("filename LIKE ? ESCAPE '!'", [$term])))
            ->latest('id');
    }
}
