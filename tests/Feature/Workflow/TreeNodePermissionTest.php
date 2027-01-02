<?php

declare(strict_types=1);

namespace OpenDxp\Bundle\AdminBundle\Tests\Feature\Workflow;

use OpenDxp\Bundle\AdminBundle\Tests\Value\ElementKind;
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
        ->and((bool) $permissions['view'])->toBeTrue();
})->with([
    'assets' => fn () => [ElementKind::asset(), ['settings', 'rename', 'publish', 'remove']],
    'documents' => fn () => [ElementKind::document(), ['settings', 'rename', 'publish']],
    'objects' => fn () => [ElementKind::object(), ['settings', 'rename', 'publish', 'delete']],
]);
