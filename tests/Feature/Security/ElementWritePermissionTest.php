<?php

declare(strict_types=1);

/**
 * OpenDXP
 *
 * This source file is licensed under the GNU General Public License version 3 (GPLv3).
 *
 * Full copyright and license information is available in
 * LICENSE.md which is distributed with this source code.
 *
 * @copyright  Copyright (c) OpenDXP (https://www.opendxp.io)
 * @license    https://www.gnu.org/licenses/gpl-3.0.html  GNU General Public License version 3 (GPLv3)
 */
namespace OpenDxp\Bundle\AdminBundle\Tests\Feature\Security;

use OpenDxp\Model\Element\Note;
use OpenDxp\Model\Element\Recyclebin;
use OpenDxp\Model\Element\Tag;
use OpenDxp\Test\Elements;
use OpenDxp\Test\Factory\DataObjectFolderFactory;
use OpenDxp\Test\Factory\DocumentFolderFactory;
use OpenDxp\Test\Factory\DocumentPageFactory;
use OpenDxp\Test\Factory\TagFactory;
use OpenDxp\Test\Factory\UserFactory;
use OpenDxp\TestFoundation\Browser;

it('changes tags only with the tag permission and the view right', function (
    array $permissions,
    array $rights,
    int $status,
) {
    [$assigned, $added] = TagFactory::createMany(2);
    $page = DocumentPageFactory::new()
        ->withTags($assigned)
        ->create();
    $user = UserFactory::new()
        ->withPermissions('documents', ...$permissions)
        ->withDocumentWorkspace($page, 'list', ...$rights)
        ->create();
    $body = [
        'assignmentElementId' => $page->getId(),
        'assignmentElementType' => 'document',
    ];

    Browser::actingAs($user)
        ->put('/admin/tags/add-tag-to-element', ['body' => [...$body, 'tagId' => $added->getId()]])
        ->assertStatus($status)
        ->delete('/admin/tags/remove-tag-from-element', ['body' => [...$body, 'tagId' => $assigned->getId()]])
        ->assertStatus($status);

    $expected = $status === 200 ? $added : $assigned;

    $tags = Tag::getTagsForElement('document', $page->getId());

    expect($tags)
        ->toHaveCount(1)
        ->and($tags[0]->getId())
        ->toBe($expected->getId());
})->with([
    'without the permission' => [[], ['view'], 403],
    'without the right' => [['tags_assignment'], [], 403],
    'with both' => [['tags_assignment'], ['view'], 200],
]);

it('assigns tags to the children the user may view and skips the others', function () {
    $tag = TagFactory::createOne();
    $parent = DocumentFolderFactory::createOne();
    $child = DocumentPageFactory::new()
        ->withParent($parent)
        ->create();
    $user = UserFactory::new()
        ->withPermissions('documents', 'tags_assignment')
        ->withDocumentWorkspace($child, 'list', 'view')
        ->create();

    Browser::actingAs($user)
        ->put('/admin/tags/do-batch-assignment', ['body' => [
            'elementType' => 'document',
            'childrenIds' => json_encode([$parent->getId(), $child->getId()], JSON_THROW_ON_ERROR),
            'assignedTags' => json_encode([$tag->getId()], JSON_THROW_ON_ERROR),
            'removeAndApply' => 'true',
        ]])
        ->assertStatus(200);

    expect(Tag::getTagsForElement('document', $parent->getId()))
        ->toBeEmpty()
        ->and(Tag::getTagsForElement('document', $child->getId()))
        ->toHaveCount(1);
});

it('keeps a user without the tag permission from assigning tags to children', function () {
    $page = DocumentPageFactory::createOne();
    $user = UserFactory::new()
        ->withPermissions('documents')
        ->withDocumentWorkspace($page, 'list', 'view')
        ->create();

    Browser::actingAs($user)
        ->get('/admin/tags/get-batch-assignment-jobs?elementType=document&elementId=' . $page->getId())
        ->assertStatus(403)
        ->put('/admin/tags/do-batch-assignment', ['body' => [
            'elementType' => 'document',
            'childrenIds' => json_encode([$page->getId()], JSON_THROW_ON_ERROR),
            'assignedTags' => json_encode([TagFactory::createOne()->getId()], JSON_THROW_ON_ERROR),
            'removeAndApply' => 'false',
        ]])
        ->assertStatus(403);

    expect(Tag::getTagsForElement('document', $page->getId()))->toBeEmpty();
});

it('adds and deletes notes only on elements the user may view', function (array $rights, int $status, array $titles) {
    $page = DocumentPageFactory::createOne();
    $note = new Note();
    $note->setElement($page);
    $note->setType('content');
    $note->setTitle('existing');
    $note->setDescription('');
    $note->setDate(time());
    $note->setLocked(false);
    $note->save();
    $user = UserFactory::new()
        ->withPermissions('documents', 'notes_events')
        ->withDocumentWorkspace($page, 'list', ...$rights)
        ->create();

    Browser::actingAs($user)
        ->post('/admin/element/note-add', ['body' => [
            'cid' => $page->getId(),
            'ctype' => 'document',
            'type' => 'content',
            'title' => 'added',
            'description' => '',
        ]])
        ->assertStatus($status)
        ->post('/admin/element/note-list-destroy', ['body' => [
            'data' => json_encode(['id' => $note->getId()], JSON_THROW_ON_ERROR),
        ]])
        ->assertStatus($status);

    $notes = new Note\Listing();
    $notes->setCondition('cid = ? AND ctype = ?', [$page->getId(), 'document']);

    expect(array_map(static fn (Note $note): string => $note->getTitle(), $notes->load()))->toBe($titles);
})->with([
    'without view' => [[], 403, ['existing']],
    'with view' => [['view'], 200, ['added']],
]);

it('deletes the note of a deleted element', function () {
    $page = DocumentPageFactory::createOne();
    $note = new Note();
    $note->setElement($page);
    $note->setType('content');
    $note->setTitle('existing');
    $note->setDescription('');
    $note->setDate(time());
    $note->setLocked(false);
    $note->save();
    $page->delete();

    Browser::actingAs(UserFactory::new()->withPermissions('notes_events')->create())
        ->post('/admin/element/note-list-destroy', ['body' => [
            'data' => json_encode(['id' => $note->getId()], JSON_THROW_ON_ERROR),
        ]])
        ->assertStatus(200);

    expect(Note::getById($note->getId()))->toBeNull();
});

it('copies an element to the recycle bin only for a user who may delete it', function (
    array $rights,
    int $status,
    int $items,
) {
    $page = DocumentPageFactory::createOne();
    $user = UserFactory::new()
        ->withPermissions('documents')
        ->withDocumentWorkspace($page, 'list', 'view', ...$rights)
        ->create();

    Browser::actingAs($user)
        ->post('/admin/recyclebin/add', ['body' => ['type' => 'document', 'id' => $page->getId()]])
        ->assertStatus($status);

    expect((new Recyclebin\Item\Listing())->getTotalCount())->toBe($items);
})->with([
    'without delete' => [[], 403, 0],
    'with delete' => [['delete'], 200, 1],
]);

it('unlocks an element with its children only for an admin', function (bool $admin, int $status, ?string $lock) {
    $page = DocumentPageFactory::createOne(['locked' => 'self']);
    $user = UserFactory::new()
        ->withPermissions('documents')
        ->withDocumentWorkspace($page, 'list', 'view', 'settings');

    Browser::actingAs(($admin ? $user->admin() : $user)->create())
        ->put('/admin/element/unlock-propagate', ['body' => ['type' => 'document', 'id' => $page->getId()]])
        ->assertStatus($status);

    expect(Elements::refresh($page)->getLocked())->toBe($lock);
})->with([
    'editor' => [false, 403, 'self'],
    'admin' => [true, 200, null],
]);

it('locks a document only for an admin', function (bool $admin, ?string $lock) {
    $page = DocumentPageFactory::createOne();
    $user = UserFactory::new()
        ->withPermissions('documents')
        ->withDocumentWorkspace($page, 'list', 'view', 'settings');

    Browser::actingAs(($admin ? $user->admin() : $user)->create())
        ->put('/admin/document/update', ['body' => ['id' => $page->getId(), 'locked' => 'self']])
        ->assertStatus(200);

    expect(Elements::refresh($page)->getLocked())->toBe($lock);
})->with([
    'editor' => [false, null],
    'admin' => [true, 'self'],
]);

it('locks a data object only for an admin', function (bool $admin, ?string $lock) {
    $folder = DataObjectFolderFactory::createOne();
    $user = UserFactory::new()
        ->withPermissions('objects')
        ->withObjectWorkspace($folder, 'list', 'view', 'settings');

    Browser::actingAs(($admin ? $user->admin() : $user)->create())
        ->put('/admin/object/update', ['body' => [
            'id' => (string) $folder->getId(),
            'values' => json_encode(['locked' => 'self'], JSON_THROW_ON_ERROR),
        ]])
        ->assertStatus(200);

    expect(Elements::refresh($folder)->getLocked())->toBe($lock);
})->with([
    'editor' => [false, null],
    'admin' => [true, 'self'],
]);
