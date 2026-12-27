<?php

use App\Enums\PageStatus;
use App\Models\Page;
use App\Models\User;

it('keeps visitors on published blocks until the draft is published', function () {
    $page = Page::create([
        'slug' => 'index',
        'title' => 'الرئيسية',
        'draft_blocks' => [['type' => 'hero', 'data' => ['tagline' => 'live']]],
        'published_blocks' => [['type' => 'hero', 'data' => ['tagline' => 'live']]],
        'status' => PageStatus::Published,
    ]);

    $page->update(['draft_blocks' => [['type' => 'hero', 'data' => ['tagline' => 'edited']]]]);

    expect($page->hasUnpublishedChanges())->toBeTrue()
        ->and($page->fresh()->published_blocks[0]['data']['tagline'])->toBe('live');

    $editor = User::factory()->editor()->create();
    $page->publish($editor, 'first edit');

    $page->refresh();

    expect($page->published_blocks[0]['data']['tagline'])->toBe('edited')
        ->and($page->hasUnpublishedChanges())->toBeFalse()
        ->and($page->status)->toBe(PageStatus::Published)
        ->and($page->revisions)->toHaveCount(1)
        ->and($page->revisions->first()->user_id)->toBe($editor->id);
});

it('restores an old revision into the draft without publishing it', function () {
    $page = Page::create(['slug' => 'about', 'title' => 'من نحن', 'draft_blocks' => [['type' => 'about', 'data' => ['v' => 1]]]]);
    $page->publish();

    $page->update(['draft_blocks' => [['type' => 'about', 'data' => ['v' => 2]]]]);
    $page->publish();

    $first = $page->revisions()->reorder('id')->first();
    $page->restoreRevision($first);
    $page->refresh();

    expect($page->draft_blocks[0]['data']['v'])->toBe(1)
        ->and($page->published_blocks[0]['data']['v'])->toBe(2)
        ->and($page->revisions)->toHaveCount(2);
});
