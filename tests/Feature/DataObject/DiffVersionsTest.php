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

use OpenDxp\Bundle\AdminBundle\Tests\Factory\TestMediaPageFactory;
use OpenDxp\Model\DataObject\Fieldcollection\Data\TestFeature;
use OpenDxp\Model\Version;
use OpenDxp\Test\Factory\AssetVideoFactory;
use OpenDxp\Test\Factory\UserFactory;
use OpenDxp\TestFoundation\Browser;
use Zenstruck\Browser\KernelBrowser;

function compareVersions(Version $older, Version $newer): KernelBrowser
{
    $admin = UserFactory::new()
        ->admin()
        ->create();

    return Browser::actingAs($admin)
        ->visit(sprintf('/admin/object/diff-versions/from/%d/to/%d', $older->getId(), $newer->getId()));
}

it('shows a localized video of a field collection item that both versions hold', function () {
    $asset = AssetVideoFactory::createOne();
    $page = TestMediaPageFactory::new()
        ->withVideoSection($asset, 'de')
        ->create();
    $olderVersion = $page->saveVersion();
    $newerVersion = $page->saveVersion();
    $thumbnail = sprintf('img[src*="get-video-thumbnail?id=%d&"]', $asset->getId());

    compareVersions($olderVersion, $newerVersion)
        ->assertStatus(200)
        ->assertElementCount($thumbnail, 2);
});

it('marks no unchanged empty localized field of a field collection item as modified', function () {
    $page = TestMediaPageFactory::new()
        ->withSection('de', ['visible' => false])
        ->create();
    $olderVersion = $page->saveVersion();
    $newerVersion = $page->saveVersion();

    compareVersions($olderVersion, $newerVersion)
        ->assertStatus(200)
        ->assertNotSeeElement('td.modified');
});

it('marks a localized boolean select of a field collection item that changes from no to empty as modified', function () {
    $page = TestMediaPageFactory::new()
        ->withSection('de', ['approved' => false])
        ->create();
    $olderVersion = $page->saveVersion();
    $page->getSections()->get(0)->setApproved(null, 'de');
    $newerVersion = $page->saveVersion();

    compareVersions($olderVersion, $newerVersion)
        ->assertStatus(200)
        ->assertSee('rejected')
        ->assertElementCount('td.modified', 1);
});

it('shows a localized video of a field collection item that the newer version adds as new', function () {
    $asset = AssetVideoFactory::createOne();
    $page = TestMediaPageFactory::new()
        ->withVideoSection($asset, 'de')
        ->create();
    $sections = $page->getSections();
    $page->setSections(null);
    $olderVersion = $page->saveVersion();
    $page->setSections($sections);
    $newerVersion = $page->saveVersion();
    $thumbnail = sprintf('img[src*="get-video-thumbnail?id=%d&"]', $asset->getId());

    compareVersions($olderVersion, $newerVersion)
        ->assertStatus(200)
        ->assertElementCount($thumbnail, 1)
        ->assertSeeElement('td.modified ' . $thumbnail);
});

it('shows a localized video of a field collection item that the newer version appends as new', function () {
    $asset = AssetVideoFactory::createOne();
    $page = TestMediaPageFactory::new()
        ->withSection('de', ['title' => 'first'])
        ->withVideoSection($asset, 'de')
        ->create();
    $sections = $page->getSections();
    $appended = $sections->get(1);
    $sections->remove(1);
    $olderVersion = $page->saveVersion();
    $sections->add($appended);
    $newerVersion = $page->saveVersion();
    $thumbnail = sprintf('img[src*="get-video-thumbnail?id=%d&"]', $asset->getId());

    compareVersions($olderVersion, $newerVersion)
        ->assertStatus(200)
        ->assertElementCount($thumbnail, 1)
        ->assertSeeElement('td.modified ' . $thumbnail);
});

it('shows a field collection item that the newer version removes without the values of another item', function () {
    $page = TestMediaPageFactory::new()
        ->withSection('de', ['title' => 'first'])
        ->withSection('de', ['title' => 'second'])
        ->create();
    $olderVersion = $page->saveVersion();
    $page->getSections()->remove(1);
    $newerVersion = $page->saveVersion();

    compareVersions($olderVersion, $newerVersion)
        ->assertStatus(200)
        ->assertElementCount('td:contains("first")', 2)
        ->assertElementCount('td.modified', 1)
        ->assertSeeElement('tr:contains("second") td.modified:empty');
});

it('shows a field collection item that an item of another type replaces as removed and the other item as new', function () {
    $page = TestMediaPageFactory::new()
        ->withSection('de', ['title' => 'first'])
        ->withSection('de', ['title' => 'second'])
        ->create();
    $olderVersion = $page->saveVersion();
    $feature = new TestFeature();
    $feature->setName('breaking');
    $sections = $page->getSections();
    $sections->setItems([
        $feature,
        $sections->get(1),
    ]);
    $newerVersion = $page->saveVersion();

    compareVersions($olderVersion, $newerVersion)
        ->assertStatus(200)
        ->assertElementCount('td.modified:contains("breaking")', 1)
        ->assertSeeElement('tr:contains("breaking") td:nth-child(3):empty')
        ->assertSeeElement('tr:contains("first") td.modified:empty')
        ->assertElementCount('td:contains("second")', 2);
});

it('shows a localized password of a field collection item as a mask', function () {
    $page = TestMediaPageFactory::new()
        ->withSection('de', ['secret' => 'first-secret'])
        ->create();
    $olderVersion = $page->getLatestVersion(includingPublished: true);
    $page->getSections()->get(0)->setSecret('second-secret', 'de');
    $newerVersion = $page->saveVersion(isAutoSave: true);

    compareVersions($olderVersion, $newerVersion)
        ->assertStatus(200)
        ->assertElementCount('tr:contains("secret/de") td:contains("******")', 2)
        ->assertNotContains('second-secret')
        ->assertNotContains('$2y$');
});

it('shows a localized password of a field collection item that the newer version adds as a mask', function () {
    $page = TestMediaPageFactory::new()
        ->withSection('de', ['secret' => 'first-secret'])
        ->create();
    $sections = $page->getSections();
    $page->setSections(null);
    $olderVersion = $page->saveVersion();
    $sections->get(0)->setSecret('added-secret', 'de');
    $page->setSections($sections);
    $newerVersion = $page->saveVersion();

    compareVersions($olderVersion, $newerVersion)
        ->assertStatus(200)
        ->assertSeeElement('tr:contains("secret/de") td.modified:contains("******")')
        ->assertNotContains('added-secret');
});

it('shows a localized text of a field collection item escaped', function () {
    $page = TestMediaPageFactory::new()
        ->withSection('de', ['title' => '<b>bold</b>'])
        ->create();
    $olderVersion = $page->saveVersion();
    $newerVersion = $page->saveVersion();

    compareVersions($olderVersion, $newerVersion)
        ->assertStatus(200)
        ->assertSee('<b>bold</b>')
        ->assertNotSeeElement('td b');
});
