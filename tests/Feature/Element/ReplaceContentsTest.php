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

namespace OpenDxp\Bundle\AdminBundle\Tests\Feature\Element;

use OpenDxp\Test\Elements;
use OpenDxp\Test\Factory\AssetTextFactory;
use OpenDxp\Test\Factory\DocumentPageFactory;
use OpenDxp\Test\Factory\TestProductFactory;
use OpenDxp\Test\Factory\UserFactory;
use OpenDxp\TestFoundation\Browser;

it('replaces the contents of a published data object only with save and publish', function (
    array $rights,
    int $status,
    string $name,
) {
    $source = TestProductFactory::new()
        ->withLocalizedValues('name', ['en' => 'copied'])
        ->create();
    $target = TestProductFactory::new()
        ->withLocalizedValues('name', ['en' => 'initial'])
        ->create();
    $user = UserFactory::new()
        ->withPermissions('objects')
        ->withObjectWorkspace($target, 'list', 'view', 'create', ...$rights)
        ->create();

    Browser::actingAs($user)
        ->post('/admin/object/copy', ['body' => [
            'sourceId' => $source->getId(),
            'targetId' => $target->getId(),
            'type' => 'replace',
        ]])
        ->assertStatus($status);

    expect(Elements::refresh($target)->getName('en'))->toBe($name);
})->with([
    'without save' => [['publish'], 403, 'initial'],
    'without publish' => [['save'], 403, 'initial'],
    'with save and publish' => [['save', 'publish'], 200, 'copied'],
]);

it('replaces the contents of an unpublished data object with save', function () {
    $source = TestProductFactory::new()
        ->withLocalizedValues('name', ['en' => 'copied'])
        ->create();
    $target = TestProductFactory::new()
        ->withLocalizedValues('name', ['en' => 'initial'])
        ->unpublished()
        ->create();
    $user = UserFactory::new()
        ->withPermissions('objects')
        ->withObjectWorkspace($target, 'list', 'view', 'create', 'save')
        ->create();

    Browser::actingAs($user)
        ->post('/admin/object/copy', ['body' => [
            'sourceId' => $source->getId(),
            'targetId' => $target->getId(),
            'type' => 'replace',
        ]])
        ->assertStatus(200);

    $target = Elements::refresh($target);

    expect($target->getName('en'))
        ->toBe('copied')
        ->and($target->isPublished())
        ->toBeFalse();
});

it('replaces the contents of a published document only with save and publish', function (
    array $rights,
    int $status,
    string $title,
) {
    $source = DocumentPageFactory::createOne(['title' => 'copied']);
    $target = DocumentPageFactory::createOne(['title' => 'initial']);
    $user = UserFactory::new()
        ->withPermissions('documents')
        ->withDocumentWorkspace($target, 'list', 'view', 'create', ...$rights)
        ->create();

    Browser::actingAs($user)
        ->post('/admin/document/copy', ['body' => [
            'sourceId' => $source->getId(),
            'targetId' => $target->getId(),
            'type' => 'replace',
        ]])
        ->assertStatus($status);

    expect(Elements::refresh($target)->getTitle())->toBe($title);
})->with([
    'without save' => [['publish'], 403, 'initial'],
    'without publish' => [['save'], 403, 'initial'],
    'with save and publish' => [['save', 'publish'], 200, 'copied'],
]);

it('replaces the contents of an unpublished document with save', function () {
    $source = DocumentPageFactory::createOne(['title' => 'copied']);
    $target = DocumentPageFactory::new()
        ->unpublished()
        ->create(['title' => 'initial']);
    $user = UserFactory::new()
        ->withPermissions('documents')
        ->withDocumentWorkspace($target, 'list', 'view', 'create', 'save')
        ->create();

    Browser::actingAs($user)
        ->post('/admin/document/copy', ['body' => [
            'sourceId' => $source->getId(),
            'targetId' => $target->getId(),
            'type' => 'replace',
        ]])
        ->assertStatus(200);

    expect(Elements::refresh($target)->getTitle())->toBe('copied');
});

it('replaces the contents of an asset only with publish', function (array $rights, int $status, string $data) {
    $source = AssetTextFactory::createOne(['data' => 'copied']);
    $target = AssetTextFactory::createOne(['data' => 'initial']);
    $user = UserFactory::new()
        ->withPermissions('assets')
        ->withAssetWorkspace($target, 'list', 'view', 'create', ...$rights)
        ->create();

    Browser::actingAs($user)
        ->post('/admin/asset/copy', ['body' => [
            'sourceId' => $source->getId(),
            'targetId' => $target->getId(),
            'type' => 'replace',
        ]])
        ->assertStatus($status);

    expect(Elements::refresh($target)->getData())->toBe($data);
})->with([
    'without publish' => [[], 403, 'initial'],
    'with publish' => [['publish'], 200, 'copied'],
]);
