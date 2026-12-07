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

namespace OpenDxp\Bundle\AdminBundle\Tests\Feature\Element;

use OpenDxp\Bundle\AdminBundle\Event\Model\DocumentDeleteInfoEvent;
use OpenDxp\Bundle\AdminBundle\Handler\Element\GetDeleteInfo\GetDeleteInfoHandler;
use OpenDxp\Bundle\AdminBundle\Handler\Element\GetDeleteInfo\GetDeleteInfoPayload;
use OpenDxp\Bundle\AdminBundle\Handler\Element\GetDeleteInfo\GetDeleteInfoResult;
use OpenDxp\Event\DocumentEvents;
use OpenDxp\Model\Document\Page;
use OpenDxp\Test\Factory\DocumentPageFactory;
use OpenDxp\TestFoundation\Container;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\Routing\RouterInterface;

function deleteInfo(Page $page, EventDispatcher $events = new EventDispatcher()): GetDeleteInfoResult
{
    $handler = new GetDeleteInfoHandler($events, Container::get(RouterInterface::class));

    return $handler(new GetDeleteInfoPayload(
        id: (string) $page->getId(),
        type: 'document',
    ));
}

it('offers to delete a document nobody refuses to delete', function () {
    $page = DocumentPageFactory::new()->create();

    $result = deleteInfo($page);

    expect($result->errors)
        ->toBeFalse()
        ->and($result->itemResults)->sequence(
            fn ($item) => $item->toMatchArray([
                'id' => $page->getId(),
                'allowed' => true,
            ]),
        );
});

it('refuses to delete a locked document', function () {
    $page = DocumentPageFactory::new()->create(['locked' => 'self']);

    $result = deleteInfo($page);

    expect($result->errors)
        ->toBeTrue()
        ->and($result->deletejobs)->toBeEmpty()
        ->and($result->itemResults)->sequence(
            fn ($item) => $item->toMatchArray([
                'id' => $page->getId(),
                'reason' => 'Element is locked',
                'allowed' => false,
            ]),
        );
});

it('refuses to delete a document a listener of the delete info event refuses', function () {
    $page = DocumentPageFactory::new()->create();
    $events = new EventDispatcher();
    $events->addListener(DocumentEvents::DELETE_INFO, static function (DocumentDeleteInfoEvent $event): void {
        $event->setDeletionAllowed(false);
        $event->setReason('still in use');
    });

    $result = deleteInfo($page, $events);

    expect($result->errors)
        ->toBeTrue()
        ->and($result->deletejobs)->toBeEmpty()
        ->and($result->itemResults)->sequence(
            fn ($item) => $item->toMatchArray([
                'id' => $page->getId(),
                'reason' => 'still in use',
                'allowed' => false,
            ]),
        );
});
