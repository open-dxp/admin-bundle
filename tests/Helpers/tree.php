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

use OpenDxp\Bundle\AdminBundle\Tests\Value\ElementKind;
use OpenDxp\Model\Element\ElementInterface;
use OpenDxp\Model\User;
use OpenDxp\TestFoundation\Browser;

/**
 * Returns the tree nodes of an element's children, as the user's browser receives them.
 *
 * @return list<array<string, mixed>>
 */
function treeNodes(ElementKind $kind, ElementInterface $parent, User $user): array
{
    $content = Browser::actingAs($user)
        ->visit(sprintf(
            '/admin/%s/tree-get-children-by-id-paginated?node=%d&limit=100&view=0',
            $kind->name,
            $parent->getId(),
        ))
        ->content();

    return json_decode($content, true, flags: JSON_THROW_ON_ERROR)['nodes'];
}
