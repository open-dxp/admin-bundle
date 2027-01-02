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

namespace OpenDxp\Bundle\AdminBundle\Handler\Tags\DoBatchAssignment;

use OpenDxp\Model\Element\Service;
use OpenDxp\Model\Element\Tag;

final class DoBatchAssignmentHandler
{
    public function __invoke(DoBatchAssignmentPayload $payload): void
    {
        $elementIds = [];
        foreach ($payload->childrenIds as $id) {
            // The jobs also list parents that the user reaches only through a child.
            if (Service::getElementById($payload->elementType, (int) $id)?->isAllowed('view')) {
                $elementIds[] = (int) $id;
            }
        }

        Tag::batchAssignTagsToElement(
            $payload->elementType,
            $elementIds,
            $payload->assignedTags,
            $payload->doCleanupTags,
        );
    }
}
