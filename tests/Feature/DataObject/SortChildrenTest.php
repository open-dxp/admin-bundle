<?php

declare(strict_types=1);

namespace OpenDxp\Bundle\AdminBundle\Tests\Feature\DataObject;

use OpenDxp\Test\Elements;
use OpenDxp\Test\Factory\DataObjectFolderFactory;
use OpenDxp\Test\Factory\UserFactory;
use OpenDxp\TestFoundation\Browser;

it('changes the sort order of a folder only with settings', function (
    array $rights,
    int $status,
    string $sortOrder,
) {
    $folder = DataObjectFolderFactory::createOne();
    $user = UserFactory::new()
        ->withPermissions('objects')
        ->withObjectWorkspace($folder, 'list', 'view', ...$rights)
        ->create();

    Browser::actingAs($user)
        ->put('/admin/object/change-children-sort-by', ['body' => [
            'id' => $folder->getId(),
            'sortBy' => 'key',
            'childrenSortOrder' => 'DESC',
        ]])
        ->assertStatus($status);

    expect(Elements::refresh($folder)->getChildrenSortOrder())->toBe($sortOrder);
})->with([
    'without settings' => [['publish'], 403, 'ASC'],
    'with settings' => [['settings'], 200, 'DESC'],
]);
