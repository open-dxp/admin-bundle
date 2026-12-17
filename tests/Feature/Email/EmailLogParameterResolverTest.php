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

namespace OpenDxp\Bundle\AdminBundle\Tests\Feature\Email;

use OpenDxp\Bundle\AdminBundle\Service\Email\EmailLogParameterResolver;
use OpenDxp\Model\Document;
use OpenDxp\Model\Element\ElementInterface;
use OpenDxp\Test\Factory\DocumentPageFactory;
use OpenDxp\Test\Factory\UserFactory;

function loggedElementParameter(ElementInterface $element): array
{
    return [
        'key' => 'page',
        'data' => ['type' => 'object', 'objectId' => $element->getId(), 'objectClass' => $element::class],
    ];
}

it('restores an element of the email log', function () {
    $page = DocumentPageFactory::createOne();

    $parameter = (new EmailLogParameterResolver())->resolveParameter(loggedElementParameter($page));

    expect($parameter)
        ->toBeInstanceOf(Document\Page::class)
        ->getId()->toBe($page->getId());
});

it('restores an element of the email log with a leading backslash in its class', function () {
    $page = DocumentPageFactory::createOne();
    $loggedParameter = loggedElementParameter($page);
    $loggedParameter['data']['objectClass'] = '\\' . $loggedParameter['data']['objectClass'];

    expect((new EmailLogParameterResolver())->resolveParameter($loggedParameter))
        ->getId()->toBe($page->getId());
});

it('restores no element that was deleted since', function () {
    $page = DocumentPageFactory::createOne();
    $loggedParameter = loggedElementParameter($page);
    $page->delete();

    expect((new EmailLogParameterResolver())->resolveParameter($loggedParameter))->toBeNull();
});

it('restores an element for a user who may view it', function () {
    $page = DocumentPageFactory::createOne();
    $user = UserFactory::new()
        ->withPermissions('documents')
        ->withDocumentWorkspace($page, 'list', 'view')
        ->create();

    expect((new EmailLogParameterResolver())->resolveParameter(loggedElementParameter($page), $user))
        ->getId()->toBe($page->getId());
});

it('restores no element for a user who may not view it', function () {
    $page = DocumentPageFactory::createOne();
    $user = UserFactory::new()
        ->withPermissions('documents')
        ->create();

    expect((new EmailLogParameterResolver())->resolveParameter(loggedElementParameter($page), $user))->toBeNull();
});
