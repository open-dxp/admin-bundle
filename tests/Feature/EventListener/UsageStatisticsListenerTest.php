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

namespace OpenDxp\Bundle\AdminBundle\Tests\Feature\EventListener;

use Monolog\Handler\TestHandler;
use OpenDxp\Test\Factory\TestProductFactory;
use OpenDxp\Test\Factory\UserFactory;
use OpenDxp\TestFoundation\Browser;
use OpenDxp\TestFoundation\Container;

function getLoggedParameters(string $url, array $body): array
{
    $admin = UserFactory::new()
        ->admin()
        ->create();
    $handler = new TestHandler();
    Container::get('monolog.logger.admin_statistics')->pushHandler($handler);

    Browser::actingAs($admin)->put($url, ['body' => $body]);

    return $handler->getRecords()[0]->context[3];
}

it('logs which element is saved but not its data', function () {
    $product = TestProductFactory::createOne();

    $parameters = getLoggedParameters('/admin/object/save?task=publish', [
        'id' => $product->getId(),
        'data' => json_encode(['customerPassword' => 'new-password']),
    ]);

    expect($parameters)->toBe([
        'task' => 'publish',
        'id' => (string) $product->getId(),
        'data' => '{...}',
    ]);
});

it('logs no password of a batch edit', function () {
    $parameters = getLoggedParameters('/admin/object-helper/batch', [
        'data' => json_encode([
            'name' => 'password',
            'value' => 'new-password',
            'valueType' => 'primitive',
            'language' => 'default',
            'job' => TestProductFactory::createOne()->getId(),
        ]),
    ]);

    expect($parameters)->toBe(['data' => '{...}']);
});

it('masks a password that is a parameter of its own', function () {
    $parameters = getLoggedParameters('/admin/user/update', [
        'id' => '0',
        'newPassword' => 'new-password',
    ]);

    expect($parameters)->toBe([
        'id' => '0',
        'newPassword' => '***',
    ]);
});
