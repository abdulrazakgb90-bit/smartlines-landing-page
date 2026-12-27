<?php

namespace App\Models;

use App\Enums\PageStatus;
use App\Exceptions\PageEditConflict;
use App\Models\Concerns\HasSeoMeta;
use Closure;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * A page is a list of blocks. Editors work on `draft_blocks`; visitors only
 * ever see `published_blocks`.
 *
 * @property array<int, array<string, mixed>>|null $draft_blocks
 * @property array<int, array<string, mixed>>|null $published_blocks
 */
#[Fillable(['slug', 'title', 'draft_blocks', 'published_blocks', 'status', 'version', 'published_at', 'updated_by'])]
class Page extends Model
{
    use HasSeoMeta;

    /** Older revisions are pruned so the table does not grow forever. */
    public const MAX_REVISIONS = 50;

    protected function casts(): array
    {
        return [
            'draft_blocks' => 'array',
            'published_blocks' => 'array',
            'status' => PageStatus::class,
            'version' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(PageRevision::class)->latest()->latest('id');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function hasUnpublishedChanges(): bool
    {
        return $this->draft_blocks !== $this->published_blocks;
    }

    /**
     * Save the draft. `$expectedVersion` is the version the editor loaded: if the page has moved on
     * (someone else saved, restored or published), nothing is written and PageEditConflict is thrown.
     * Saving identical blocks is a no-op, so autosave does not bump the version.
     *
     * @param  array<int, array<string, mixed>>  $blocks
     */
    public function saveDraft(array $blocks, int $expectedVersion, ?User $by = null): void
    {
        $this->withVersion($expectedVersion, function () use ($blocks, $by) {
            if ($this->draft_blocks === $blocks) {
                return;
            }

            $this->forceFill(['draft_blocks' => $blocks, 'version' => $this->version + 1, 'updated_by' => $by?->id])->save();
        });
    }

    /**
     * Make the current draft live and keep a revision of what was published. Pass the version you
     * saw so you cannot publish a draft someone else changed since. Without it, no check is made
     * (seeders and internal code only).
     */
    public function publish(?User $by = null, ?string $note = null, ?int $expectedVersion = null): void
    {
        $this->withVersion($expectedVersion, function () use ($by, $note) {
            if ($this->status === PageStatus::Published && ! $this->hasUnpublishedChanges()) {
                return;
            }

            $blocks = $this->draft_blocks ?? [];

            $this->revisions()->create(['user_id' => $by?->id, 'blocks' => $blocks, 'note' => $note]);

            $this->forceFill([
                'published_blocks' => $blocks,
                'status' => PageStatus::Published,
                'published_at' => now(),
                'updated_by' => $by?->id,
            ])->save();

            $this->pruneRevisions();
        });
    }

    /**
     * Put an older revision back into the draft (it still has to be published). Unpublished work in
     * the current draft is kept as a revision first, so a restore can itself be undone.
     */
    public function restoreRevision(PageRevision $revision, ?User $by = null, ?int $expectedVersion = null): void
    {
        abort_unless($revision->page_id === $this->id, 404);

        $this->withVersion($expectedVersion, function () use ($revision, $by) {
            $latest = $this->revisions()->first();

            if ($this->draft_blocks !== null && $this->draft_blocks !== $revision->blocks && $latest?->blocks !== $this->draft_blocks) {
                $this->revisions()->create(['user_id' => $by?->id, 'blocks' => $this->draft_blocks, 'note' => __('editor.note_before_restore')]);
            }

            $this->forceFill(['draft_blocks' => $revision->blocks, 'version' => $this->version + 1, 'updated_by' => $by?->id])->save();

            $this->pruneRevisions();
        });
    }

    /** Run `$write` in a transaction on the freshly locked row, after checking the version. */
    private function withVersion(?int $expectedVersion, Closure $write): void
    {
        DB::transaction(function () use ($expectedVersion, $write) {
            $locked = static::query()->lockForUpdate()->findOrFail($this->getKey());

            if ($expectedVersion !== null && $locked->version !== $expectedVersion) {
                throw new PageEditConflict($locked);
            }

            $this->setRawAttributes($locked->getAttributes(), true);

            $write();
        });
    }

    private function pruneRevisions(): void
    {
        $keep = $this->revisions()->limit(self::MAX_REVISIONS)->pluck('id');

        $this->revisions()->whereNotIn('id', $keep)->delete();
    }
}
