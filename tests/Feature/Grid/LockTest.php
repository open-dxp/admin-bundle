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

use OpenDxp\Bundle\AdminBundle\Mapper\GridData\DataObject as GridData;
use OpenDxp\Test\Factory\TestProductFactory;

it('returns the lock state for grid rows but not for related objects', function () {
    $accessory = TestProductFactory::new()->create(['locked' => 'self']);
    $product = TestProductFactory::new()->create([
        'locked' => 'self',
        'accessories' => [$accessory],
    ]);

    $row = GridData::getData(
        $product,
        ['accessories'],
        'en',
    );

    expect($row['locked'])->toBeTrue()
        ->and($row['accessories'])->toHaveCount(1)
        ->and($row['accessories'][0])->not->toHaveKey('locked');
});
