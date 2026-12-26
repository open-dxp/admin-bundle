<?php

declare(strict_types=1);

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
