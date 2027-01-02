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

namespace OpenDxp\Bundle\AdminBundle\Handler\Tags\AddTagToElement;

use OpenDxp\Bundle\AdminBundle\Exception\AdminOperationFailedException;
use OpenDxp\Model\Element\Service;
use OpenDxp\Model\Element\Tag;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

final class AddTagToElementHandler
{
    public function __invoke(AddTagToElementPayload $payload): AddTagToElementResult
    {
        $tag = Tag::getById($payload->tagId);
        if (!$tag) {
            throw new AdminOperationFailedException('Tag with ID ' . $payload->tagId . ' not found.');
        }

        if (!Service::getElementById($payload->elementType, $payload->elementId)?->isAllowed('view')) {
            throw new AccessDeniedHttpException();
        }

        Tag::addTagToElement($payload->elementType, $payload->elementId, $tag);

        return new AddTagToElementResult(id: $tag->getId() ?? 0);
    }
}
