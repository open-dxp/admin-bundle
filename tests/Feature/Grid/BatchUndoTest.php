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
use OpenDxp\Bundle\AdminBundle\Handler\Element\ListBatchEdits\ListBatchEditsHandler;
use OpenDxp\Bundle\AdminBundle\Handler\Element\UndoBatchEdit\UndoBatchEditHandler;
use OpenDxp\Bundle\AdminBundle\Handler\Element\UndoBatchEdit\UndoBatchEditPayload;
use OpenDxp\Model\DataObject\TestProduct;
use OpenDxp\Model\Version;
use OpenDxp\Test\Elements;
use OpenDxp\Test\Factory\UserFactory;
use OpenDxp\TestFoundation\Admin;
use OpenDxp\TestFoundation\Container;

const BATCH_ID = '3f1c2a4e-9b7d-4c1e-8a2f-5d6e7f8a9b0c';

/**
 * @return list<array<string, mixed>>
 */
function listBatchEdits(): array
{
    return Container::get(ListBatchEditsHandler::class)()->data;
}

function undoObjectBatchEdit(TestProduct $object, string $batchId = BATCH_ID): void
{
    Container::get(UndoBatchEditHandler::class)(new UndoBatchEditPayload(
        batchId: $batchId,
        elementType: 'object',
        elementId: $object->getId(),
    ));
}

it('restores the version before the batch edit', function () {
    $object = createBatchProduct(true, 'publish', 'versions');
    executeObjectBatch($object->getId(), 'name', 'changed', BATCH_ID);

    undoObjectBatchEdit($object);

    expect(Elements::refresh($object)->getName('en'))->toBe('initial');
});

it('notes the batch edit and its undo in the versions', function () {
    $object = createBatchProduct(true, 'publish', 'versions');
    executeObjectBatch($object->getId(), 'name', 'changed', BATCH_ID);
    undoObjectBatchEdit($object);

    $notes = array_map(
        fn (Version $version) => $version->getNote(),
        Elements::refresh($object)->getVersions(),
    );

    expect($notes)->toContain('Batch edit ' . BATCH_ID, 'Undo of batch edit ' . BATCH_ID);
});

it('restores the published state before the batch edit', function () {
    $object = createBatchProduct(true, 'publish', 'unpublish', 'versions');
    executeObjectBatch($object->getId(), 'published', false, BATCH_ID);

    undoObjectBatchEdit($object);

    expect(Elements::refresh($object)->isPublished())->toBeTrue();
});

it('leaves an object that was changed after the batch edit', function () {
    $object = createBatchProduct(true, 'publish', 'versions');
    executeObjectBatch($object->getId(), 'name', 'changed', BATCH_ID);

    $changedObject = Elements::refresh($object);
    $changedObject->setName('changed later', 'en');
    $changedObject->save();

    expect(fn () => undoObjectBatchEdit($object))
        ->toThrow(AdminOperationFailedException::class, 'changed after the batch edit');
    expect(Elements::refresh($object)->getName('en'))->toBe('changed later');
});

it('undoes a batch edit only once', function () {
    $object = createBatchProduct(true, 'publish', 'versions');
    executeObjectBatch($object->getId(), 'name', 'changed', BATCH_ID);
    undoObjectBatchEdit($object);

    expect(fn () => undoObjectBatchEdit($object))
        ->toThrow(AdminOperationFailedException::class, 'no batch edit of this element to undo');
});

it('has nothing to undo for a batch edit without a batch id', function () {
    $object = createBatchProduct(true, 'publish', 'versions');
    executeObjectBatch($object->getId(), 'name', 'changed');

    expect(fn () => undoObjectBatchEdit($object))
        ->toThrow(AdminOperationFailedException::class, 'no batch edit of this element to undo');
    expect(Elements::refresh($object)->getName('en'))->toBe('changed');
});

it('refuses the undo of a batch edit of another user', function () {
    $object = createBatchProduct(true, 'publish', 'versions');
    executeObjectBatch($object->getId(), 'name', 'changed', BATCH_ID);

    Admin::actingAs(UserFactory::new()->admin()->create());

    expect(fn () => undoObjectBatchEdit($object))
        ->toThrow(AdminOperationFailedException::class, 'no batch edit of this element to undo');
    expect(Elements::refresh($object)->getName('en'))->toBe('changed');
});

it('refuses the undo without the versions permission', function () {
    $object = createBatchProduct(true, 'publish');
    executeObjectBatch($object->getId(), 'name', 'changed', BATCH_ID);

    expect(fn () => undoObjectBatchEdit($object))
        ->toThrow(AdminOperationFailedException::class, 'Permission denied.');
    expect(Elements::refresh($object)->getName('en'))->toBe('changed');
});

it('lists the batch edit with the elements to undo', function () {
    $object = createBatchProduct(true, 'publish', 'versions');
    executeObjectBatch($object->getId(), 'name', 'changed', BATCH_ID);

    expect(listBatchEdits())->toHaveCount(1)
        ->and(listBatchEdits()[0])->toMatchArray([
            'batchId' => BATCH_ID,
            'elementType' => 'object',
            'className' => 'TestProduct',
            'fieldName' => 'name',
            'language' => 'en',
            'operation' => 'set',
            'elementCount' => 1,
            'pendingElementIds' => [$object->getId()],
        ]);
});

it('no longer lists a batch edit that was undone', function () {
    $object = createBatchProduct(true, 'publish', 'versions');
    executeObjectBatch($object->getId(), 'name', 'changed', BATCH_ID);
    undoObjectBatchEdit($object);

    expect(listBatchEdits())->toBeEmpty();
});

it('does not list the batch edits of another user', function () {
    $object = createBatchProduct(true, 'publish', 'versions');
    executeObjectBatch($object->getId(), 'name', 'changed', BATCH_ID);

    Admin::actingAs(UserFactory::new()->admin()->create());

    expect(listBatchEdits())->toBeEmpty();
});

it('does not record a batch edit under the batch id of another user', function () {
    $firstObject = createBatchProduct(true, 'publish', 'versions');
    executeObjectBatch($firstObject->getId(), 'name', 'changed', BATCH_ID);

    $secondObject = createBatchProduct(true, 'publish', 'versions');
    executeObjectBatch($secondObject->getId(), 'name', 'changed', BATCH_ID);

    expect(listBatchEdits())->toBeEmpty();
    expect(fn () => undoObjectBatchEdit($secondObject))
        ->toThrow(AdminOperationFailedException::class, 'no batch edit of this element to undo');
    expect(Elements::refresh($secondObject)->getName('en'))->toBe('changed');
});
