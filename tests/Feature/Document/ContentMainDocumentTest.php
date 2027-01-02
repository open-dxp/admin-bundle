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

namespace OpenDxp\Bundle\AdminBundle\Tests\Feature\Document;

use OpenDxp\Bundle\AdminBundle\Handler\Document\Page\SavePage\SavePagePayload;
use OpenDxp\Bundle\AdminBundle\Mapper\Document\DocumentPayloadMapper;
use OpenDxp\Model\Document\Editable\Input;
use OpenDxp\Model\Document\Page;
use OpenDxp\Test\Elements;
use OpenDxp\Test\Factory\DocumentFolderFactory;
use OpenDxp\Test\Factory\DocumentPageFactory;
use OpenDxp\Test\Factory\UserFactory;
use OpenDxp\TestFoundation\Browser;
use OpenDxp\TestFoundation\Container;

/**
 * The editmode sends only the editables a page does not inherit. Without editables in the request, it sends null.
 *
 * @param array<string, array{type: string, data: mixed}>|null $editables
 */
function publishPage(Page $page, ?array $editables): Page
{
    $page = Elements::refresh($page);
    $payload = new SavePagePayload(
        id: $page->getId(),
        task: 'publish',
        settings: null,
        editables: $editables,
        appendEditables: false,
        properties: null,
        scheduler: null,
        missingRequiredEditable: null,
    );

    Container::get(DocumentPayloadMapper::class)->applyPagePayload($payload, $page, 'publish');
    $page->save();

    return Elements::refresh($page);
}

beforeEach(function () {
    $this->main = DocumentPageFactory::new()
        ->withEditables(['headline' => (new Input())->setDataFromResource('from the main document')])
        ->create();
    $this->page = DocumentPageFactory::new()
        ->withEditables(['headline' => (new Input())->setDataFromResource('own')])
        ->withContentMainDocument($this->main)
        ->create();
});

it('drops the own editables when the editmode sends none because all are inherited', function () {
    $page = publishPage($this->page, []);

    expect($page->getEditables())
        ->toBeEmpty()
        ->and($page->getEditable('headline'))
        ->getValue()->toBe('from the main document')
        ->getInherited()->toBeTrue();
});

it('keeps only the editables the editmode sends', function () {
    $page = publishPage($this->page, [
        'subline' => [
            'type' => 'input',
            'data' => 'own subline',
        ],
    ]);

    expect(array_keys($page->getEditables()))
        ->toBe(['subline'])
        ->and($page->getEditable('headline'))
        ->getValue()->toBe('from the main document');
});

it('keeps the own editables when the save sends no editables', function () {
    $page = publishPage($this->page, null);

    expect(array_keys($page->getEditables()))
        ->toBe(['headline'])
        ->and($page->getEditable('headline'))
        ->getValue()->toBe('own');
});

it('refuses to change the main document without the rights on both documents', function (
    array $rights,
    array $mainRights,
) {
    $main = DocumentPageFactory::createOne();
    $user = UserFactory::new()
        ->withPermissions('documents')
        ->withDocumentWorkspace($this->page, 'list', 'view', ...$rights)
        ->withDocumentWorkspace($main, 'list', ...$mainRights)
        ->create();

    Browser::actingAs($user)
        ->put('/admin/page/change-main-document', ['body' => [
            'id' => $this->page->getId(),
            'contentMainDocumentPath' => $main->getRealFullPath(),
        ]])
        ->assertStatus(403);

    expect(Elements::refresh($this->page)->getLatestVersion()?->loadData()?->getContentMainDocumentId())->toBeNull();
})->with([
    'without settings' => [['save'], ['view']],
    'without save' => [['settings'], ['view']],
    'without view on the main document' => [['settings', 'save'], []],
]);

it('changes the main document with the rights on both documents', function () {
    $main = DocumentPageFactory::createOne();
    $user = UserFactory::new()
        ->withPermissions('documents')
        ->withDocumentWorkspace($this->page, 'list', 'view', 'settings', 'save')
        ->withDocumentWorkspace($main, 'list', 'view')
        ->create();

    Browser::actingAs($user)
        ->put('/admin/page/change-main-document', ['body' => [
            'id' => $this->page->getId(),
            'contentMainDocumentPath' => $main->getRealFullPath(),
        ]])
        ->assertStatus(200);

    expect(Elements::refresh($this->page)->getLatestVersion()->loadData()->getContentMainDocumentId())
        ->toBe($main->getId());
});

it('returns to the published main document, even if the user may not view it', function () {
    $main = DocumentPageFactory::createOne();
    $user = UserFactory::new()
        ->withPermissions('documents')
        ->withDocumentWorkspace($this->page, 'list', 'view', 'settings', 'save')
        ->withDocumentWorkspace($main, 'list', 'view')
        ->create();
    $change = fn (Page $main) => Browser::actingAs($user)
        ->put('/admin/page/change-main-document', ['body' => [
            'id' => $this->page->getId(),
            'contentMainDocumentPath' => $main->getRealFullPath(),
        ]])
        ->assertStatus(200);

    $change($main);
    $change($this->main);

    expect(Elements::refresh($this->page)->getLatestVersion()->loadData()->getContentMainDocumentId())
        ->toBe($this->main->getId());
});

it('resets the content to the main document of the draft, even if the user may not view it', function () {
    $main = DocumentPageFactory::createOne();
    $user = UserFactory::new()
        ->withPermissions('documents')
        ->withDocumentWorkspace($this->page, 'list', 'view', 'settings', 'save')
        ->create();
    $body = [
        'id' => $this->page->getId(),
        'contentMainDocumentPath' => $main->getRealFullPath(),
    ];

    Browser::actingAs(UserFactory::new()->admin()->create())
        ->put('/admin/page/change-main-document', ['body' => $body])
        ->assertStatus(200);

    Browser::actingAs($user)
        ->put('/admin/page/change-main-document', ['body' => $body])
        ->assertStatus(200);
});

it('refuses to create a page with a main document the user may not view', function () {
    $parent = DocumentFolderFactory::createOne();
    $user = UserFactory::new()
        ->withPermissions('documents')
        ->withDocumentWorkspace($parent, 'list', 'view', 'create')
        ->withDocumentWorkspace($this->main, 'list')
        ->create();

    Browser::actingAs($user)
        ->post('/admin/document/add', ['body' => [
            'parentId' => $parent->getId(),
            'type' => 'page',
            'key' => 'translation',
            'inheritanceSource' => $this->main->getId(),
        ]])
        ->assertStatus(403);

    expect(Page::getByPath($parent->getRealFullPath() . '/translation'))->toBeNull();
});

it('creates a page with a main document the user may view', function () {
    $parent = DocumentFolderFactory::createOne();
    $user = UserFactory::new()
        ->withPermissions('documents')
        ->withDocumentWorkspace($parent, 'list', 'view', 'create')
        ->withDocumentWorkspace($this->main, 'list', 'view')
        ->create();

    Browser::actingAs($user)
        ->post('/admin/document/add', ['body' => [
            'parentId' => $parent->getId(),
            'type' => 'page',
            'key' => 'translation',
            'inheritanceSource' => $this->main->getId(),
        ]])
        ->assertStatus(200);

    expect(Page::getByPath($parent->getRealFullPath() . '/translation')->getContentMainDocumentId())
        ->toBe($this->main->getId());
});

it('creates a page without a main document when the request sends its path', function () {
    $parent = DocumentFolderFactory::createOne();
    $user = UserFactory::new()
        ->withPermissions('documents')
        ->withDocumentWorkspace($parent, 'list', 'view', 'create')
        ->withDocumentWorkspace($this->main, 'list')
        ->create();

    Browser::actingAs($user)->post('/admin/document/add', ['body' => [
        'parentId' => $parent->getId(),
        'type' => 'page',
        'key' => 'translation',
        'inheritanceSource' => $this->main->getRealFullPath(),
    ]]);

    expect(Page::getByPath($parent->getRealFullPath() . '/translation'))
        ->not->toBeNull()
        ->getContentMainDocumentId()->toBeNull();
});
