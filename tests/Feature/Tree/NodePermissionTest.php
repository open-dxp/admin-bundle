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

namespace OpenDxp\Bundle\AdminBundle\Tests\Feature\Tree;

use OpenDxp\Bundle\AdminBundle\Service\Element\ElementServiceInterface;
use OpenDxp\Bundle\AdminBundle\Tests\Value\ElementKind;
use OpenDxp\Model\Document\Page;
use OpenDxp\Test\Factory\DocumentPageFactory;
use OpenDxp\Test\Factory\UserFactory;
use OpenDxp\TestFoundation\Container;

it('offers only the rights of the workspace', function (ElementKind $kind, string $right) {
    $folder = $kind->folder('workspace')
        ->create();
    $kind->leaf('element')
        ->withParent($folder)
        ->create();
    $user = $kind->withWorkspace(
        UserFactory::new()
            ->withPermissions($kind->permission),
        $folder,
        'list',
        'view',
        $right,
    )->create();

    $permissions = treeNodes($kind, $folder, $user)[0]['permissions'];

    expect([
        'settings' => (bool) $permissions['settings'],
        'rename' => (bool) $permissions['rename'],
        'publish' => (bool) $permissions['publish'],
        'create' => (bool) $permissions['create'],
        'delete' => (bool) ($permissions['remove'] ?? $permissions['delete']),
    ])->toBe([
        'settings' => $right === 'settings',
        'rename' => $right === 'rename',
        'publish' => $right === 'publish',
        'create' => $right === 'create',
        'delete' => $right === 'delete',
    ]);
})->with([
    'assets' => fn () => ElementKind::asset(),
    'documents' => fn () => ElementKind::document(),
    'objects' => fn () => ElementKind::object(),
])->with(['settings', 'rename', 'publish', 'create', 'delete']);

it('tells whether the user may save an element', function (ElementKind $kind, array $rights, bool $isAllowed) {
    $folder = $kind->folder('workspace')
        ->create();
    $kind->leaf('element')
        ->withParent($folder)
        ->create();
    $user = $kind->withWorkspace(
        UserFactory::new()
            ->withPermissions($kind->permission),
        $folder,
        'list',
        'view',
        ...$rights,
    )->create();

    $permissions = treeNodes($kind, $folder, $user)[0]['permissions'];

    expect((bool) $permissions['save'])->toBe($isAllowed);
})->with([
    'documents' => fn () => ElementKind::document(),
    'objects' => fn () => ElementKind::object(),
])->with([
    'without save' => [['create'], false],
    'with save' => [['save'], true],
]);

it('keeps the rights that a document type with its own tree config leaves out', function () {
    $document = new class() extends Page {
        protected string $type = 'printcontainer';

        /**
         * @return array<string, mixed>
         */
        public function getTreeNodeConfig(): array
        {
            return ['permissions' => ['view' => true, 'publish' => false]];
        }
    };
    $document->setId(DocumentPageFactory::createOne()->getId());
    $document->setKey('catalog');

    $permissions = Container::get(ElementServiceInterface::class)->getElementTreeNodeConfig($document)['permissions'];

    expect((bool) $permissions['save'])->toBeTrue()
        ->and($permissions['publish'])->toBeFalse();
});
