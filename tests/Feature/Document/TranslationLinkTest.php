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

use OpenDxp\Model\Document;
use OpenDxp\Test\Factory\DocumentPageFactory;
use OpenDxp\Test\Factory\UserFactory;
use OpenDxp\TestFoundation\Browser;

it('links a translation only when the user may view both documents', function (array $rights, int $status, int $links) {
    $source = DocumentPageFactory::new()->withLocale('en')->create();
    $target = DocumentPageFactory::new()->withLocale('de')->create();
    $user = UserFactory::new()
        ->withPermissions('documents')
        ->withDocumentWorkspace($source, 'list', 'view')
        ->withDocumentWorkspace($target, 'list', ...$rights)
        ->create();

    Browser::actingAs($user)
        ->post('/admin/document/translation-add', ['body' => [
            'sourceId' => $source->getId(),
            'targetPath' => $target->getRealFullPath(),
        ]])
        ->assertStatus($status);

    expect((new Document\Service())->getTranslations($source))->toHaveCount($links);
})->with([
    'without view' => [[], 403, 0],
    'with view' => [['view'], 200, 2],
]);

it('unlinks a translation only when the user may view both documents', function (array $rights, int $status, int $links) {
    $source = DocumentPageFactory::new()->withLocale('en')->create();
    $target = DocumentPageFactory::new()->withLocale('de')->withTranslationOf($source)->create();
    $user = UserFactory::new()
        ->withPermissions('documents')
        ->withDocumentWorkspace($source, 'list', 'view')
        ->withDocumentWorkspace($target, 'list', ...$rights)
        ->create();

    Browser::actingAs($user)
        ->delete('/admin/document/translation-remove', ['body' => [
            'sourceId' => $source->getId(),
            'targetId' => $target->getId(),
        ]])
        ->assertStatus($status);

    expect((new Document\Service())->getTranslations($source))->toHaveCount($links);
})->with([
    'without view' => [[], 403, 2],
    'with view' => [['view'], 200, 0],
]);

it('creates a translation only when the user may view the base document', function (array $rights, int $links) {
    $source = DocumentPageFactory::new()->withLocale('en')->create();
    $parent = DocumentPageFactory::new()->withLocale('de')->create();
    $user = UserFactory::new()
        ->withPermissions('documents')
        ->withDocumentWorkspace($source, 'list', ...$rights)
        ->withDocumentWorkspace($parent, 'list', 'view', 'create')
        ->create();

    Browser::actingAs($user)->post('/admin/document/add', [
        'ajax' => true,
        'body' => [
            'parentId' => $parent->getId(),
            'type' => 'page',
            'key' => 'translation',
            'translationsBaseDocument' => $source->getId(),
            'language' => 'de',
        ],
    ]);

    expect((new Document\Service())->getTranslations($source))
        ->toHaveCount($links)
        ->and(Document::getByPath($parent->getRealFullPath() . '/translation') !== null)
        ->toBe($links > 0);
})->with([
    'without view' => [[], 0],
    'with view' => [['view'], 2],
]);
