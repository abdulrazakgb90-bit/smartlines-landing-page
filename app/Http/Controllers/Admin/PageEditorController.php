<?php

namespace App\Http\Controllers\Admin;

use App\Blocks\BlockRegistry;
use App\Enums\PageStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PageDraftRequest;
use App\Models\Page;
use App\Models\PageRevision;
use App\Support\PageSeo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * Backend of the visual editor (PRD section 7): load and save the draft, publish, revisions,
 * restore and the draft preview. The routes carry the policies; the version number in each
 * write is what stops two editors overwriting each other.
 */
class PageEditorController extends Controller
{
    public function __construct(private readonly BlockRegistry $registry) {}

    /** The page list, with the entry point to the visual editor. */
    public function index(): Response
    {
        return Inertia::render('admin/pages/Index', [
            'pages' => Page::orderBy('id')->get()->map(fn (Page $p) => [
                'id' => $p->id,
                'slug' => $p->slug,
                'title' => $p->title,
                'status' => $p->status->value,
                'has_unpublished_changes' => $p->hasUnpublishedChanges(),
                'updated_at' => $p->updated_at?->toIso8601String(),
                'url' => $p->slug === 'index' ? '/' : '/'.$p->slug,
            ]),
        ]);
    }

    /** The editor screen. Its code is a separate bundle that only signed-in editors ever load. */
    public function edit(Page $page): Response
    {
        return Inertia::render('admin/PageEditor', $this->editorProps($page));
    }

    /**
     * The page the editor shows inside its iframe: the real public layout and blocks, drawn from
     * what the editor sends over postMessage. It carries no content of its own.
     */
    public function canvas(Request $request, Page $page): SymfonyResponse
    {
        $response = Inertia::render('public/EditorCanvas', [
            'page' => ['slug' => $page->slug, 'title' => $page->title],
        ])->toResponse($request);

        $response->headers->set('X-Robots-Tag', 'noindex, nofollow, noarchive');
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }

    public function show(Page $page): JsonResponse
    {
        return response()->json($this->state($page) + $this->editorData($page));
    }

    public function save(PageDraftRequest $request, Page $page): JsonResponse
    {
        $blocks = $this->registry->sanitize($request->validated('blocks'));
        $this->registry->validate($blocks);

        $page->saveDraft($blocks, $request->integer('version'), $request->user());

        // Echo the cleaned blocks: they can differ from what was sent (stripped tags).
        return response()->json($this->state($page->refresh()) + ['blocks' => $page->draft_blocks, 'message' => __('editor.saved')]);
    }

    public function publish(PageDraftRequest $request, Page $page): JsonResponse
    {
        // The stored draft must still satisfy the schema (a block type or media file may be gone since it was saved).
        try {
            $this->registry->validate($page->draft_blocks ?? []);
        } catch (ValidationException $e) {
            throw ValidationException::withMessages($e->errors() + ['blocks' => __('editor.invalid_blocks')]);
        }

        $changed = $page->status !== PageStatus::Published || $page->hasUnpublishedChanges();

        $page->publish($request->user(), $request->input('note'), $request->integer('version'));

        return response()->json($this->state($page->refresh()) + [
            'message' => $changed ? __('editor.published') : __('editor.nothing_to_publish'),
        ]);
    }

    public function revisions(Page $page): JsonResponse
    {
        return response()->json([
            'revisions' => $page->revisions()->with('user:id,name')->get()->map(fn (PageRevision $r) => [
                'id' => $r->id,
                'note' => $r->note,
                'user' => $r->user?->name,
                'created_at' => $r->created_at?->toIso8601String(),
                'blocks_count' => count($r->blocks ?? []),
                'is_published' => $r->blocks === $page->published_blocks,
            ]),
        ]);
    }

    public function restore(PageDraftRequest $request, Page $page, PageRevision $revision): JsonResponse
    {
        $page->restoreRevision($revision, $request->user(), $request->integer('version'));

        return response()->json($this->state($page->refresh()) + ['blocks' => $page->draft_blocks, 'message' => __('editor.restored')]);
    }

    /** The draft as visitors would see it once published. Signed-in editors only, never indexed or cached. */
    public function preview(Request $request, Page $page): SymfonyResponse
    {
        $response = Inertia::render('public/Page', [
            'page' => ['slug' => $page->slug, 'title' => $page->title],
            'blocks' => $this->registry->hydrate($page->draft_blocks),
            'seo' => PageSeo::for(null, $page->title, ['no_index' => true]),
        ])->toResponse($request);

        $response->headers->set('X-Robots-Tag', 'noindex, nofollow, noarchive');
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }

    /** @return array<string, mixed> */
    private function editorProps(Page $page): array
    {
        return $this->state($page) + $this->editorData($page);
    }

    /**
     * Everything the editor needs to start: the draft, the field schemas, the images the draft
     * uses and the table rows its list blocks show.
     *
     * @return array<string, mixed>
     */
    private function editorData(Page $page): array
    {
        return [
            'blocks' => $page->draft_blocks ?? [],
            'schemas' => $this->registry->schemas(),
            'media' => (object) $this->registry->mediaFor($page->draft_blocks),
            'items' => (object) $this->registry->itemsByType(),
        ];
    }

    /** @return array<string, mixed> */
    private function state(Page $page): array
    {
        return [
            'page' => [
                'id' => $page->id,
                'slug' => $page->slug,
                'title' => $page->title,
                'status' => $page->status->value,
                'version' => $page->version,
                'has_unpublished_changes' => $page->hasUnpublishedChanges(),
                'published_at' => $page->published_at?->toIso8601String(),
                'updated_at' => $page->updated_at?->toIso8601String(),
            ],
            'version' => $page->version,
        ];
    }
}
