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

use OpenDxp\Bundle\AdminBundle\Perspective\Config;
use OpenDxp\Model\User;
use OpenDxp\TestFoundation\Browser;

/**
 * Stores a perspective whose dashboard "welcome" has three portlets in its left column.
 *
 * @param array<string, int> $disabledPortlets
 */
function storeDashboardPerspective(array $disabledPortlets = []): void
{
    Config::save(['default' => [
        'elementTree' => [],
        'dashboards' => [
            'disabledPortlets' => $disabledPortlets,
            'predefined' => [
                'welcome' => [
                    'positions' => [
                        [
                            ['id' => 1, 'type' => 'acme.first', 'config' => null],
                            ['id' => 3, 'type' => 'acme.hidden', 'config' => 'sales'],
                            ['id' => 2, 'type' => 'acme.last', 'config' => null],
                        ],
                        [],
                    ],
                ],
            ],
        ],
    ]], null);
}

/**
 * @return list<mixed> the left and the right column, as the frontend receives them
 */
function dashboardColumns(User $user): array
{
    return Browser::actingAs($user)
        ->visit('/admin/portal/get-configuration?key=welcome')
        ->assertSuccessful()
        ->json()
        ->decoded()['positions'];
}

/**
 * @param array<string, mixed> $body
 */
function changeDashboard(User $user, string $method, string $action, array $body): void
{
    Browser::actingAs($user)
        ->request($method, sprintf('/admin/portal/%s', $action), [
            'ajax' => true,
            'body' => ['key' => 'welcome', ...$body],
        ])
        ->assertSuccessful();
}
