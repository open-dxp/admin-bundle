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

namespace OpenDxp\Bundle\AdminBundle\Handler\Document\Translation\AddDocumentTranslation;

use Exception;
use OpenDxp\Bundle\AdminBundle\Factory\ElementServiceFactory;
use OpenDxp\Model\Document;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

final class AddDocumentTranslationHandler
{
    public function __construct(private readonly ElementServiceFactory $serviceFactory)
    {
    }

    public function __invoke(AddDocumentTranslationPayload $payload): void
    {
        $sourceDocument = Document::getById($payload->sourceId);
        $targetDocument = Document::getByPath($payload->targetPath);

        if (!$sourceDocument || !$targetDocument) {
            return;
        }

        if (!$sourceDocument->isAllowed('view') || !$targetDocument->isAllowed('view')) {
            throw new AccessDeniedHttpException();
        }

        if (empty($sourceDocument->getProperty('language'))) {
            throw new Exception(sprintf('Source Document(ID:%s) Language(Properties) missing', $sourceDocument->getId()));
        }

        if (empty($targetDocument->getProperty('language'))) {
            throw new Exception(sprintf('Target Document(ID:%s) Language(Properties) missing', $targetDocument->getId()));
        }

        $service = $this->serviceFactory->createDocumentService();
        if ($service->getTranslationSourceId($targetDocument) != $targetDocument->getId()) {
            throw new Exception('Target Document already linked to Source Document ID(' . $service->getTranslationSourceId($targetDocument) . '). Please unlink existing relation first.');
        }

        $service->addTranslation($sourceDocument, $targetDocument);
    }
}
