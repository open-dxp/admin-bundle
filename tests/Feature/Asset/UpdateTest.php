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

namespace OpenDxp\Bundle\AdminBundle\Tests\Feature\Asset;

use OpenDxp\Test\Elements;
use OpenDxp\Test\Factory\AssetImageFactory;
use OpenDxp\Test\Factory\UserFactory;
use OpenDxp\TestFoundation\Browser;

it('renames an asset and ignores custom settings in the update request', function () {
    $admin = UserFactory::new()
        ->admin()
        ->create();
    $asset = AssetImageFactory::createOne();

    Browser::actingAs($admin)
        ->put('/admin/asset/update', [
            'body' => [
                'id' => $asset->getId(),
                'filename' => 'renamed.jpg',
                'customSettings' => serialize(['injected' => true]),
            ],
        ])
        ->assertSuccessful();

    expect(Elements::refresh($asset))
        ->getFilename()
        ->toBe('renamed.jpg')
        ->getCustomSetting('injected')
        ->toBeNull();
});
