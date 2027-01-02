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
