<?php

namespace App\Http\Controllers\Admin\Concerns;

use App\Http\Requests\Admin\ReorderRequest;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Saves a manual order (`sort_order`) sent as the full list of ids, top first. */
trait ReordersRecords
{
    /** @param class-string<Model> $model */
    protected function applyOrder(string $model, ReorderRequest $request): void
    {
        $ids = array_map('intval', $request->validated('ids'));

        if ($model::query()->whereIn('id', $ids)->count() !== count($ids)) {
            throw ValidationException::withMessages(['ids' => __('validation.exists', ['attribute' => 'ids'])]);
        }

        DB::transaction(function () use ($model, $ids) {
            foreach ($ids as $position => $id) {
                $model::query()->whereKey($id)->update(['sort_order' => $position + 1]);
            }
        });
    }

    /** @param class-string<Model> $model */
    protected function nextOrder(string $model): int
    {
        return ((int) $model::query()->max('sort_order')) + 1;
    }
}
