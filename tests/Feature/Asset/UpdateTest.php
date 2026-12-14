<?php

declare(strict_types=1);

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
