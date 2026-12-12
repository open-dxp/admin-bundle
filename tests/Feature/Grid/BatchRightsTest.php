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

namespace OpenDxp\Bundle\AdminBundle\Tests\Feature\Grid;

use OpenDxp\Bundle\AdminBundle\Exception\AdminOperationFailedException;
use OpenDxp\Test\Elements;

it('refuses a batch edit without the rights of a single save', function (
    bool $isPublished,
    array $rights,
    string $name,
    string|bool $value,
) {
    $object = createBatchProduct($isPublished, ...$rights);

    expect(fn () => executeObjectBatch($object->getId(), $name, $value))
        ->toThrow(AdminOperationFailedException::class, 'Permission denied.');
    expect(Elements::refresh($object))
        ->isPublished()
        ->toBe($isPublished)
        ->getName('en')
        ->toBe('initial');
})->with([
    'a value of a published object' => [true, [], 'name', 'changed'],
    'publishing' => [false, ['unpublish'], 'published', true],
    'unpublishing' => [true, ['publish'], 'published', false],
]);

it('saves a batch edit with the rights of a single save', function (
    array $rights,
    string $name,
    string|bool $value,
    bool $isPublished,
    string $text,
) {
    $object = createBatchProduct(true, ...$rights);

    executeObjectBatch($object->getId(), $name, $value);

    expect(Elements::refresh($object))
        ->isPublished()
        ->toBe($isPublished)
        ->getName('en')
        ->toBe($text);
})->with([
    'a value of a published object' => [['publish'], 'name', 'changed', true, 'changed'],
    'unpublishing' => [['unpublish'], 'published', false, false, 'initial'],
]);
