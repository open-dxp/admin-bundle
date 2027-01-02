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

namespace OpenDxp\Bundle\AdminBundle\Handler\Element\UnlockPropagate;

use OpenDxp\Bundle\AdminBundle\Exception\AdminOperationFailedException;
use OpenDxp\Bundle\AdminBundle\Service\Admin\AdminUserContextInterface;
use OpenDxp\Model\Element\Service;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

final class UnlockPropagateHandler
{
    public function __construct(private readonly AdminUserContextInterface $userContext)
    {
    }

    public function __invoke(UnlockPropagatePayload $payload): void
    {
        if (!$this->userContext->getAdminUser()?->isAdmin()) {
            throw new AccessDeniedHttpException();
        }

        $element = Service::getElementById($payload->type, $payload->id);
        if (!$element) {
            throw new AdminOperationFailedException();
        }

        $element->unlockPropagate();
    }
}
