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

namespace OpenDxp\Bundle\AdminBundle\Tests\Unit\Service\Email;

use DateTimeImmutable;
use OpenDxp\Bundle\AdminBundle\Service\Email\EmailLogParameterResolver;

function simpleLoggedParameter(int|string $key, mixed $value): array
{
    return ['key' => $key, 'data' => ['type' => 'simple', 'value' => $value]];
}

it('restores simple values of the email log', function () {
    $parameters = (new EmailLogParameterResolver())->resolveParameters([
        simpleLoggedParameter('firstname', 'Max'),
        simpleLoggedParameter('orderNumber', 4711),
        simpleLoggedParameter('comment', null),
    ]);

    expect($parameters)->toBe([
        'firstname' => 'Max',
        'orderNumber' => 4711,
        'comment' => null,
    ]);
});

it('restores lists of the email log with their nested lists', function () {
    $parameters = (new EmailLogParameterResolver())->resolveParameters([
        [
            'key' => 'order',
            'children' => [
                simpleLoggedParameter('number', '4711'),
                [
                    'key' => 'items',
                    'children' => [
                        simpleLoggedParameter(0, 'Chair'),
                        simpleLoggedParameter(1, 'Table'),
                    ],
                ],
            ],
        ],
    ]);

    expect($parameters)->toBe([
        'order' => [
            'number' => '4711',
            'items' => ['Chair', 'Table'],
        ],
    ]);
});

it('skips entries of the email log without a key', function () {
    $parameters = (new EmailLogParameterResolver())->resolveParameters([
        ['data' => ['type' => 'simple', 'value' => 'lost']],
        'not an entry',
        simpleLoggedParameter('kept', 'value'),
    ]);

    expect($parameters)->toBe(['kept' => 'value']);
});

it('restores no element from a class that is not an element', function (string $className) {
    $parameter = (new EmailLogParameterResolver())->resolveParameter([
        'key' => 'element',
        'data' => ['type' => 'object', 'objectClass' => $className, 'objectId' => 1],
    ]);

    expect($parameter)->toBeNull();
})->with([
    'a class that does not exist' => ['App\\Model\\DoesNotExist'],
    'a class that is no element' => [DateTimeImmutable::class],
]);

it('restores no value that is not simple', function () {
    $parameter = (new EmailLogParameterResolver())->resolveParameter([
        'key' => 'injected',
        'data' => ['type' => 'simple', 'value' => ['nested' => 'array']],
    ]);

    expect($parameter)->toBeNull();
});
