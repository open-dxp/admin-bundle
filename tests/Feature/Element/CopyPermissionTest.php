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

namespace OpenDxp\Bundle\AdminBundle\Tests\Feature\Element;

use OpenDxp\Bundle\AdminBundle\Tests\Value\ElementKind;
use OpenDxp\Model\Element\ElementInterface;
use OpenDxp\Model\Element\Service;
use OpenDxp\Model\User;
use OpenDxp\Test\Factory\UserFactory;
use OpenDxp\TestFoundation\Browser;

/**
 * Creates the tree that the tests copy to /target, with one element kind throughout:
 *
 *     /company/team/anna
 *     /company/salaries/march
 *     /company/salaries/april
 *     /company/contact
 *
 * @return array<string, ElementInterface> every element by its key
 */
function companyTree(ElementKind $kind): array
{
    $tree['company'] = $kind->folder('company')
        ->create();
    $tree['target'] = $kind->folder('target')
        ->create();

    $tree['team'] = $kind->folder('team')
        ->withParent($tree['company'])
        ->create();
    $tree['salaries'] = $kind->folder('salaries')
        ->withParent($tree['company'])
        ->create();
    $tree['contact'] = $kind->leaf('contact')
        ->withParent($tree['company'])
        ->create();

    $tree['anna'] = $kind->leaf('anna')
        ->withParent($tree['team'])
        ->create();
    $tree['march'] = $kind->leaf('march')
        ->withParent($tree['salaries'])
        ->create();
    $tree['april'] = $kind->leaf('april')
        ->withParent($tree['salaries'])
        ->create();

    return $tree;
}

/**
 * Creates a user who may paste into the target folder.
 *
 * @param array<string, ElementInterface> $tree
 * @param list<string> $open
 * @param list<string> $closed
 */
function copyingUser(ElementKind $kind, array $tree, array $open, array $closed): User
{
    $user = $kind->withWorkspace(
        UserFactory::new()
            ->withPermissions($kind->permission),
        $tree['target'],
        'list',
        'view',
        'create',
    );

    return $kind->withWorkspaces(
        $user,
        open: array_map(static fn (string $key): ElementInterface => $tree[$key], $open),
        closed: array_map(static fn (string $key): ElementInterface => $tree[$key], $closed),
    )->create();
}

/**
 * Pastes the company folder into the target folder. It requests the paste jobs and sends each of them, as the
 * browser does.
 *
 * @param array<string, ElementInterface> $tree
 *
 * @return bool whether the admin reports skipped elements
 */
function pasteCompany(ElementKind $kind, array $tree, User $user, string $type = 'recursive'): bool
{
    $browser = Browser::actingAs($user);
    $content = $browser
        ->visit(sprintf(
            '/admin/%s/copy-info?type=%s&sourceId=%d&targetId=%d',
            $kind->name,
            $type,
            $tree['company']->getId(),
            $tree['target']->getId(),
        ))
        ->content();
    $copyInfo = json_decode($content, true, flags: JSON_THROW_ON_ERROR);

    foreach ($copyInfo['pastejobs'] as [$job]) {
        $browser
            ->request($job['method'], $job['url'], ['body' => $job['params']])
            ->assertStatus(200);
    }

    return $copyInfo['skipped'];
}

/**
 * @param array<string, ElementInterface> $tree
 *
 * @return list<string> the keys of the elements below the target folder
 */
function copiedKeys(ElementKind $kind, array $tree): array
{
    return array_keys(array_filter(
        $tree,
        static fn (ElementInterface $element): bool => Service::getElementByPath(
            $kind->name,
            $tree['target']->getRealFullPath() . $element->getRealFullPath(),
        ) !== null,
    ));
}

dataset('kinds', [
    'assets' => fn () => ElementKind::asset(),
    'documents' => fn () => ElementKind::document(),
    'objects' => fn () => ElementKind::object(),
]);

it('copies a folder with every element the user may view', function (ElementKind $kind) {
    $tree = companyTree($kind);
    $user = copyingUser($kind, $tree, open: ['company'], closed: []);

    $skipped = pasteCompany($kind, $tree, $user);

    expect($skipped)
        ->toBeFalse()
        ->and(copiedKeys($kind, $tree))
        ->toEqualCanonicalizing(array_keys(array_diff_key($tree, ['target' => true])));
})->with('kinds');

it('skips a subfolder the user may not view', function (ElementKind $kind, array $open, bool $reported) {
    $tree = companyTree($kind);
    $user = copyingUser($kind, $tree, $open, closed: ['salaries']);

    $skipped = pasteCompany($kind, $tree, $user);

    expect($skipped)
        ->toBe($reported)
        ->and(copiedKeys($kind, $tree))
        ->toEqualCanonicalizing([
            'company',
            'team',
            'anna',
            'contact',
        ]);
})->with('kinds')->with([
    'that the tree hides' => [['company'], false],
    'that the tree shows for its open child' => [['company', 'april'], true],
]);

it('refuses to copy an element the user may not view', function (ElementKind $kind) {
    $tree = companyTree($kind);
    $user = copyingUser($kind, $tree, open: [], closed: []);

    Browser::actingAs($user)
        ->post(sprintf('/admin/%s/copy', $kind->name), ['body' => [
            'sourceId' => $tree['company']->getId(),
            'targetId' => $tree['target']->getId(),
            'type' => 'child',
        ]])
        ->assertStatus(403);

    expect(copiedKeys($kind, $tree))->toBe([]);
})->with('kinds');

it('copies a folder without its children', function (ElementKind $kind) {
    $tree = companyTree($kind);
    $user = copyingUser($kind, $tree, open: ['company'], closed: []);

    $skipped = pasteCompany($kind, $tree, $user, 'child');

    expect($skipped)
        ->toBeFalse()
        ->and(copiedKeys($kind, $tree))
        ->toBe(['company']);
})->with('kinds');

it('updates the reference of an object to itself when its children are skipped', function () {
    $kind = ElementKind::object();
    $tree = companyTree($kind);
    $tree['company']
        ->setProperty('self', 'object', $tree['company'])
        ->save();
    $user = copyingUser(
        $kind,
        $tree,
        open: ['company'],
        closed: [
            'team',
            'salaries',
            'contact',
        ],
    );

    pasteCompany($kind, $tree, $user, 'recursive-update-references');

    $copy = Service::getElementByPath('object', '/target/company');

    expect($copy->getProperty('self')->getId())->toBe($copy->getId());
});
