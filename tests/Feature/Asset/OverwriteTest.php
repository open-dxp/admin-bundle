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
use OpenDxp\Test\Factory\AssetFolderFactory;
use OpenDxp\Test\Factory\AssetTextFactory;
use OpenDxp\Test\Factory\UserFactory;
use OpenDxp\TestFoundation\Browser;
use ZipArchive;

it('overwrites an asset by upload only with the right to publish it', function (
    array $rights,
    bool $isSuccess,
    string $data,
) {
    $folder = AssetFolderFactory::createOne();
    $asset = AssetTextFactory::new()
        ->withParent($folder)
        ->with(['data' => 'existing'])
        ->create();
    $user = UserFactory::new()
        ->withPermissions('assets')
        ->withAssetWorkspace($folder, 'list', 'view', 'create', ...$rights)
        ->create();

    Browser::actingAs($user)
        ->post('/admin/asset/add-asset', [
            'ajax' => true,
            'query' => [
                'parentId' => $folder->getId(),
                'allowOverwrite' => 1,
            ],
            'body' => [
                'type' => 'base64',
                'filename' => $asset->getFilename(),
                'data' => base64_encode('uploaded'),
            ],
        ])
        ->assertJsonMatches('success', $isSuccess);

    expect(Elements::refresh($asset)->getData())->toBe($data);
})->with([
    'without publish' => [[], false, 'existing'],
    'with publish' => [['publish'], true, 'uploaded'],
]);

it('overwrites an asset by zip import only with the right to publish it', function (array $rights, string $data) {
    $folder = AssetFolderFactory::createOne();
    $asset = AssetTextFactory::new()
        ->withParent($folder)
        ->with(['data' => 'existing'])
        ->create();
    $user = UserFactory::new()
        ->withPermissions('assets')
        ->withAssetWorkspace($folder, 'list', 'view', 'create', ...$rights)
        ->create();

    $jobId = uniqid();
    $zipPath = sprintf('%s/%s.zip', OPENDXP_SYSTEM_TEMP_DIRECTORY, $jobId);
    $zip = new ZipArchive();
    $zip->open($zipPath, ZipArchive::CREATE);
    $zip->addFromString($asset->getFilename(), 'imported');
    $zip->close();

    Browser::actingAs($user)
        ->post('/admin/asset/import-zip-files', ['body' => [
            'parentId' => $folder->getId(),
            'jobId' => $jobId,
            'offset' => 0,
            'limit' => 1,
            'allowOverwrite' => 'true',
            'last' => 1,
        ]])
        ->assertSuccessful();

    expect(Elements::refresh($asset)->getData())->toBe($data);
})->with([
    'without publish' => [[], 'existing'],
    'with publish' => [['publish'], 'imported'],
]);
