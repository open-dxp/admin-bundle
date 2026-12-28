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

use OpenDxp\Model\Site;
use OpenDxp\Test\Factory\DocumentPageFactory;
use OpenDxp\Test\Factory\SiteFactory;
use OpenDxp\Test\Factory\UserFactory;
use OpenDxp\TestFoundation\Browser;

it('creates a site only with the permission for sites', function (array $permissions, int $status, bool $created) {
    $page = DocumentPageFactory::createOne();
    $user = UserFactory::new()
        ->withPermissions(...$permissions)
        ->create();

    Browser::actingAs($user)
        ->put('/admin/document/update-site', ['body' => ['id' => $page->getId(), 'mainDomain' => 'site.example']])
        ->assertStatus($status);

    expect(Site::getByRootId($page->getId()) !== null)->toBe($created);
})->with([
    'without sites' => [['documents'], 403, false],
    'with sites' => [['documents', 'sites'], 200, true],
]);

it('keeps a site and its settings from a user without the permission for sites', function () {
    $site = SiteFactory::createOne(['mainDomain' => 'site.example']);
    $user = UserFactory::new()
        ->withPermissions('documents')
        ->create();

    Browser::actingAs($user)
        ->post('/admin/document/get-site-custom-settings', ['body' => ['id' => $site->getId()]])
        ->assertStatus(403)
        ->delete('/admin/document/remove-site', ['body' => ['id' => $site->getRootId()]])
        ->assertStatus(403);
});
