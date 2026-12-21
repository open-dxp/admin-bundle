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

namespace OpenDxp\Bundle\AdminBundle\Handler\Element\ListBatchEdits;

use OpenDxp\Bundle\AdminBundle\Service\Admin\AdminUserContextInterface;
use OpenDxp\Bundle\AdminBundle\Service\Grid\GridBatchUndoService;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

final class ListBatchEditsHandler
{
    public function __construct(
        private readonly AdminUserContextInterface $userContext,
        private readonly GridBatchUndoService $gridBatchUndoService,
    ) {
    }

    public function __invoke(): ListBatchEditsResult
    {
        $adminUser = $this->userContext->getAdminUser() ?? throw new AccessDeniedHttpException();

        return new ListBatchEditsResult($this->gridBatchUndoService->listBatchEdits($adminUser));
    }
}
