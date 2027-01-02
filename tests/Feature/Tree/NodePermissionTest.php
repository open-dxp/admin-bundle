<?php

declare(strict_types=1);

namespace OpenDxp\Bundle\AdminBundle\Tests\Feature\Tree;

use OpenDxp\Bundle\AdminBundle\Tests\Value\ElementKind;
use OpenDxp\Test\Factory\UserFactory;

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
        'delete' => (bool) ($permissions['remove'] ?? $permissions['delete']),
    ])->toBe([
        'settings' => $right === 'settings',
        'rename' => $right === 'rename',
        'publish' => $right === 'publish',
        'delete' => $right === 'delete',
    ]);
})->with([
    'assets' => fn () => ElementKind::asset(),
    'documents' => fn () => ElementKind::document(),
    'objects' => fn () => ElementKind::object(),
])->with(['settings', 'rename', 'publish', 'delete']);
