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

namespace OpenDxp\Bundle\AdminBundle\Tests\Feature\Portal;

use OpenDxp\Bundle\AdminBundle\Repository\DashboardRepository;
use OpenDxp\Model\User;
use OpenDxp\Test\Factory\UserFactory;
use OpenDxp\TestFoundation\Container;
use Symfony\Component\Filesystem\Filesystem;

/**
 * Stores a dashboard as the perspective editor creates it, plus one portlet the user added.
 */
function storePortletsWithoutId(User $user): void
{
    Container::get(DashboardRepository::class)->save($user, [
        'welcome' => [
            'positions' => [
                [
                    ['type' => 'acme.first', 'config' => null],
                    ['id' => null, 'type' => 'acme.second', 'config' => null],
                    ['id' => 4, 'type' => 'acme.third', 'config' => null],
                ],
                [
                    ['type' => 'acme.fourth', 'config' => null],
                ],
            ],
        ],
    ]);
}

beforeEach(function () {
    $this->user = UserFactory::new()
        ->admin()
        ->create();
});

afterEach(function () {
    // Dashboards are files, so the rollback of the transaction does not remove them.
    (new Filesystem())->remove(sprintf('%s/portal', OPENDXP_CONFIGURATION_DIRECTORY));
});

it('shows the other portlets of a column with a disabled portlet', function () {
    storeDashboardPerspective(['acme.hidden' => 1]);

    $columns = dashboardColumns($this->user);

    expect($columns)->toBe([
        [
            ['id' => 1, 'type' => 'acme.first', 'config' => null],
            ['id' => 2, 'type' => 'acme.last', 'config' => null],
        ],
        [],
    ]);
});

it('keeps disabled portlets when the dashboard changes', function (
    string $method,
    string $action,
    array $body,
    array $expectedIds,
) {
    storeDashboardPerspective(['acme.hidden' => 1]);

    changeDashboard($this->user, $method, $action, $body);
    storeDashboardPerspective();

    [$left, $right] = dashboardColumns($this->user);

    expect([array_column($left, 'id'), array_column($right, 'id')])
        ->toBe($expectedIds)
        ->and(array_column($left, 'config', 'type')['acme.hidden'])
        ->toBe('sales');
})->with([
    'a new portlet' => [
        'POST',
        'add-widget',
        ['type' => 'acme.new'],
        [[1, 3, 2, 4], []],
    ],
    'a removed portlet' => [
        'DELETE',
        'remove-widget',
        ['id' => 1],
        [[3, 2], []],
    ],
    'a configured portlet' => [
        'PUT',
        'update-portlet-config',
        ['id' => 2, 'config' => 'orders'],
        [[1, 3, 2], []],
    ],
    'a portlet moved to the top' => [
        'PUT',
        'reorder-widget',
        ['id' => 2, 'column' => 0, 'nextId' => 1],
        [[2, 1, 3], []],
    ],
    'a portlet moved to the end' => [
        'PUT',
        'reorder-widget',
        ['id' => 1, 'column' => 0, 'nextId' => ''],
        [[3, 2, 1], []],
    ],
    'a portlet moved to the other column' => [
        'PUT',
        'reorder-widget',
        ['id' => 2, 'column' => 1, 'nextId' => ''],
        [[1, 3], [2]],
    ],
]);

it('moves a portlet between two portlets behind a disabled one', function () {
    storeDashboardPerspective(['acme.hidden' => 1]);
    changeDashboard($this->user, 'POST', 'add-widget', ['type' => 'acme.new']);

    changeDashboard($this->user, 'PUT', 'reorder-widget', ['id' => 1, 'column' => 0, 'nextId' => 4]);

    [$left] = dashboardColumns($this->user);

    expect(array_column($left, 'id'))->toBe([2, 1, 4]);
});

it('stores no empty entry when the moved portlet no longer exists', function () {
    storeDashboardPerspective();
    changeDashboard($this->user, 'DELETE', 'remove-widget', ['id' => 1]);

    changeDashboard($this->user, 'PUT', 'reorder-widget', ['id' => 1, 'column' => 0, 'nextId' => 3]);

    $dashboards = Container::get(DashboardRepository::class)->load($this->user);

    expect($dashboards['welcome']['positions'][0])->toBe([
        ['id' => 3, 'type' => 'acme.hidden', 'config' => 'sales'],
        ['id' => 2, 'type' => 'acme.last', 'config' => null],
    ]);
});

it('reads stored columns with gaps and empty entries as lists', function () {
    Container::get(DashboardRepository::class)->save($this->user, [
        'welcome' => [
            'positions' => [
                [
                    0 => ['id' => 1, 'type' => 'acme.first', 'config' => null],
                    2 => null,
                    3 => ['id' => 2, 'type' => 'acme.last', 'config' => null],
                ],
                null,
            ],
        ],
    ]);

    $columns = dashboardColumns($this->user);

    expect($columns)->toBe([
        [
            ['id' => 1, 'type' => 'acme.first', 'config' => null],
            ['id' => 2, 'type' => 'acme.last', 'config' => null],
        ],
        [],
    ]);
});

it('gives portlets without an id a free one', function () {
    storePortletsWithoutId($this->user);

    [$left, $right] = dashboardColumns($this->user);

    expect(array_column($left, 'id', 'type'))
        ->toBe(['acme.first' => 5, 'acme.second' => 6, 'acme.third' => 4])
        ->and(array_column($right, 'id', 'type'))
        ->toBe(['acme.fourth' => 7]);
});

it('changes portlets stored without an id', function (
    string $method,
    string $action,
    array $body,
    array $expectedTypes,
) {
    storePortletsWithoutId($this->user);

    changeDashboard($this->user, $method, $action, $body);

    [$left] = dashboardColumns($this->user);

    expect(array_column($left, 'type'))->toBe($expectedTypes);
})->with([
    'a removed portlet' => [
        'DELETE',
        'remove-widget',
        ['id' => 5],
        ['acme.second', 'acme.third'],
    ],
    'a moved portlet' => [
        'PUT',
        'reorder-widget',
        ['id' => 5, 'column' => 0, 'nextId' => 4],
        ['acme.second', 'acme.first', 'acme.third'],
    ],
    'a portlet moved in front of one without an id' => [
        'PUT',
        'reorder-widget',
        ['id' => 4, 'column' => 0, 'nextId' => 5],
        ['acme.third', 'acme.first', 'acme.second'],
    ],
]);

it('saves the configuration of a portlet stored without an id', function () {
    storePortletsWithoutId($this->user);

    changeDashboard($this->user, 'PUT', 'update-portlet-config', ['id' => 5, 'config' => 'orders']);

    [$left] = dashboardColumns($this->user);

    expect(array_column($left, 'config', 'type'))
        ->toBe(['acme.first' => 'orders', 'acme.second' => null, 'acme.third' => null]);
});
