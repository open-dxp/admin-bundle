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

namespace OpenDxp\Bundle\AdminBundle\Handler\Document\ChangeMainDocument;

use OpenDxp\Bundle\AdminBundle\Helper\DocumentVersionHelper;
use OpenDxp\Bundle\AdminBundle\Service\Admin\AdminUserContextInterface;
use OpenDxp\Model\Document\PageSnippet;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

final class ChangeMainDocumentHandler
{
    public function __construct(private readonly AdminUserContextInterface $userContext)
    {
    }

    public function __invoke(ChangeMainDocumentPayload $payload): void
    {
        $doc = PageSnippet::getById($payload->id);
        if (!$doc instanceof PageSnippet) {
            return;
        }

        if (!$doc->isAllowed('settings') || !$doc->isAllowed('save')) {
            throw new AccessDeniedHttpException();
        }

        // The editor shows the draft, and its main document may differ from the published one.
        $currentMainDocumentId = DocumentVersionHelper::resolveLatestDraft(
            $doc,
            userId: $this->userContext->getAdminUser()?->getId(),
        )->getContentMainDocumentId();

        $doc->setEditables([]);
        $doc->setContentMainDocumentId($payload->contentMainDocumentPath, true);

        $mainDocument = $doc->getContentMainDocument();
        if (
            $mainDocument &&
            $mainDocument->getId() !== $currentMainDocumentId &&
            !$mainDocument->isAllowed('view')
        ) {
            throw new AccessDeniedHttpException();
        }

        $doc->saveVersion();
    }
}
