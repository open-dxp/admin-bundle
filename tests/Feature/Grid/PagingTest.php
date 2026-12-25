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

use OpenDxp\Bundle\AdminBundle\Helper\GridHelperService;
use OpenDxp\Bundle\AdminBundle\Service\Translation\TranslationQueryService;
use OpenDxp\Model\Asset;
use OpenDxp\Model\DataObject\TestProduct;
use OpenDxp\Model\Listing\AbstractListing;
use OpenDxp\Model\Translation;
use OpenDxp\Test\Factory\AssetFolderFactory;
use OpenDxp\Test\Factory\AssetImageFactory;
use OpenDxp\Test\Factory\DataObjectFolderFactory;
use OpenDxp\Test\Factory\TestProductFactory;
use OpenDxp\Test\Factory\TranslationFactory;
use OpenDxp\Test\Factory\UserFactory;
use OpenDxp\TestFoundation\Container;

function loadPages(AbstractListing $listing, int $pages): array
{
    $rows = [];
    for ($page = 0; $page < $pages; $page++) {
        $listing->setLimit(5);
        $listing->setOffset($page * 5);
        $rows = [...$rows, ...$listing->getData()];
    }

    return $rows;
}

it('lists every object once across pages when the sorted column has equal values', function () {
    $folder = DataObjectFolderFactory::createOne();
    $products = TestProductFactory::new()
        ->withParent($folder)
        ->withLocalizedValues('name', ['en' => 'same'])
        ->many(20)
        ->create();

    $listing = Container::get(GridHelperService::class)->prepareListingForGrid(
        [
            'folderId' => $folder->getId(),
            'classId' => $products[0]->getClassId(),
            'sort' => json_encode([
                [
                    'property' => 'name',
                    'direction' => 'ASC',
                ],
            ]),
        ],
        'en',
        UserFactory::new()->admin()->create(),
    );

    expect(array_map(static fn (TestProduct $product) => $product->getId(), loadPages($listing, 4)))
        ->toEqualCanonicalizing(array_map(static fn (TestProduct $product) => $product->getId(), $products));
});

it('lists every asset once across pages when the sorted column has equal values', function () {
    $folder = AssetFolderFactory::createOne();
    $assets = AssetImageFactory::new()
        ->withParent($folder)
        ->many(20)
        ->create();

    $listing = Container::get(GridHelperService::class)->prepareAssetListingForGrid(
        [
            'folderId' => $folder->getId(),
            'sort' => json_encode([
                [
                    'property' => 'type~system',
                    'direction' => 'ASC',
                ],
            ]),
        ],
        UserFactory::new()->admin()->create(),
    );

    expect(array_map(static fn (Asset $asset) => $asset->getId(), loadPages($listing, 4)))
        ->toEqualCanonicalizing(array_map(static fn (Asset $asset) => $asset->getId(), $assets));
});

it('lists every translation once across pages when the sorted column has equal values', function (string $column) {
    $keys = array_map(static fn (int $number) => sprintf('paging.%02d', $number), range(1, 20));
    foreach ($keys as $key) {
        TranslationFactory::new()
            ->withTranslations(['en' => 'same'])
            ->create(['key' => $key]);
    }

    $listing = Container::get(TranslationQueryService::class)->createListing(
        Translation::DOMAIN_DEFAULT,
        ['en'],
        [
            'sort' => json_encode([
                [
                    'property' => $column,
                    'direction' => 'ASC',
                ],
            ]),
        ],
        null,
        'paging.',
    );

    expect(array_map(static fn (Translation $translation) => $translation->getKey(), loadPages($listing, 4)))
        ->toEqualCanonicalizing($keys);
})->with([
    'a language' => '_en',
    'a system column' => 'type',
]);
