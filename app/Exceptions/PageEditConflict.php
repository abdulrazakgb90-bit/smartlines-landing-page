<?php

namespace App\Exceptions;

use App\Models\Page;
use Exception;
use Illuminate\Http\JsonResponse;

/**
 * Thrown when the version the editor loaded is no longer the page's version, i.e. someone
 * else saved, restored or published in between. Nothing is written; the client gets a 409
 * with the current state so it can reload or let the user compare.
 */
class PageEditConflict extends Exception
{
    public function __construct(public readonly Page $current)
    {
        parent::__construct(__('editor.conflict'));
    }

    public function render(): JsonResponse
    {
        $this->current->loadMissing('updater:id,name');

        return response()->json([
            'message' => $this->getMessage(),
            'current_version' => $this->current->version,
            'updated_by' => $this->current->updater?->name,
            'updated_at' => $this->current->updated_at?->toIso8601String(),
            'blocks' => $this->current->draft_blocks,
        ], 409);
    }
}
