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

namespace OpenDxp\Bundle\AdminBundle\Tests\Feature\Workflow;

use OpenDxp;
use OpenDxp\Bundle\AdminBundle\Tests\Value\ElementKind;
use OpenDxp\Event\ElementEvents;
use OpenDxp\Event\Model\ElementEvent;
use OpenDxp\Test\Factory\UserFactory;

it('withdraws the rights a workflow denies', function (ElementKind $kind, array $denied) {
    $folder = $kind->folder('workspace')
        ->create();
    $kind->leaf('element')
        ->withParent($folder)
        ->create();
    $admin = UserFactory::new()
        ->admin()
        ->create();

    $permissions = treeNodes($kind, $folder, $admin)[0]['permissions'];

    expect(array_intersect_key($permissions, array_flip($denied)))->toEqual(array_fill_keys($denied, false))
        ->and((bool) $permissions['list'])->toBeTrue();
})->with([
    'assets' => fn () => [ElementKind::asset(), ['view', 'settings', 'rename', 'publish', 'remove']],
    'documents' => fn () => [
        ElementKind::document(),
        ['view', 'save', 'settings', 'rename', 'publish', 'unpublish', 'remove'],
    ],
    'objects' => fn () => [
        ElementKind::object(),
        ['view', 'save', 'settings', 'rename', 'publish', 'unpublish', 'delete'],
    ],
]);

it('keeps a right that a listener allows despite the workflow', function (ElementKind $kind) {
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
        'publish',
    )->create();
    OpenDxp::getEventDispatcher()->addListener(
        ElementEvents::ELEMENT_PERMISSION_IS_ALLOWED,
        static function (ElementEvent $event): void {
            if ($event->getArgument('permissionType') === 'view') {
                $event->setArgument('isAllowed', true);
            }
        },
    );

    $permissions = treeNodes($kind, $folder, $user)[0]['permissions'];

    expect((bool) $permissions['view'])->toBeTrue()
        ->and((bool) $permissions['publish'])->toBeFalse();
})->with([
    'assets' => fn () => ElementKind::asset(),
    'documents' => fn () => ElementKind::document(),
    'objects' => fn () => ElementKind::object(),
]);
