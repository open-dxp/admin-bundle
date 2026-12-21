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

use OpenDxp\Bundle\AdminBundle\Handler\DataObject\Helper\ExecuteBatch\ExecuteBatchHandler;
use OpenDxp\Bundle\AdminBundle\Handler\DataObject\Helper\ExecuteBatch\ExecuteBatchPayload;
use OpenDxp\Model\DataObject\TestProduct;
use OpenDxp\Test\Factory\TestProductFactory;
use OpenDxp\Test\Factory\UserFactory;
use OpenDxp\TestFoundation\Admin;
use OpenDxp\TestFoundation\Container;

function executeObjectBatch(int $id, string $name, string|bool $value, ?string $batchId = null): void
{
    Container::get(ExecuteBatchHandler::class)(new ExecuteBatchPayload(
        params: [
            'job' => $id,
            'name' => $name,
            'value' => $value,
            'valueType' => 'primitive',
            'language' => 'en',
            'batchId' => $batchId,
        ],
        locale: 'en',
        hasData: true,
    ));
}

/**
 * The test then acts as a user who may save the product and holds the given rights on it.
 */
function createBatchProduct(bool $isPublished, string ...$rights): TestProduct
{
    $product = TestProductFactory::new()
        ->with(['published' => $isPublished])
        ->withLocalizedValues('name', ['en' => 'initial'])
        ->create();

    Admin::actingAs(UserFactory::new()
        ->withPermissions('objects')
        ->withObjectWorkspace($product, 'list', 'view', 'save', ...$rights)
        ->create());

    return $product;
}
