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

namespace OpenDxp\Bundle\AdminBundle\Handler\Element\UndoBatchEdit;

use Exception;
use OpenDxp\Bundle\AdminBundle\Exception\AdminOperationFailedException;
use OpenDxp\Bundle\AdminBundle\Service\Admin\AdminUserContextInterface;
use OpenDxp\Bundle\AdminBundle\Service\Grid\GridBatchUndoService;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

final class UndoBatchEditHandler
{
    private const array SUPPORTED_ELEMENT_TYPES = ['asset', 'object'];

    public function __construct(
        private readonly AdminUserContextInterface $userContext,
        private readonly GridBatchUndoService $gridBatchUndoService,
    ) {
    }

    public function __invoke(UndoBatchEditPayload $payload): void
    {
        if (
            !GridBatchUndoService::isValidBatchId($payload->batchId)
            || !in_array($payload->elementType, self::SUPPORTED_ELEMENT_TYPES, true)
            || $payload->elementId < 1
        ) {
            throw new BadRequestHttpException('Invalid batch edit to undo.');
        }

        $adminUser = $this->userContext->getAdminUser() ?? throw new AccessDeniedHttpException();

        try {
            $this->gridBatchUndoService->undo(
                $payload->batchId,
                $payload->elementType,
                $payload->elementId,
                $adminUser,
            );
        } catch (Exception $e) {
            throw new AdminOperationFailedException($e->getMessage(), previous: $e);
        }
    }
}
