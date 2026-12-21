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

namespace OpenDxp\Bundle\AdminBundle\Service\Grid;

use Exception;
use OpenDxp\Model\Asset;
use OpenDxp\Model\DataObject;
use OpenDxp\Model\Element\ElementInterface;
use OpenDxp\Model\Element\Service as ElementService;
use OpenDxp\Model\Tool\TmpStore;
use OpenDxp\Model\User;
use OpenDxp\Model\Version;

/**
 * Remembers, per element, the version a grid batch edit started from, so that the user who ran the batch can
 * restore it. An element is restored only while its current state is still the one the batch saved.
 *
 * The undo information lives in the tmp store and expires with its default lifetime: one entry per element, tagged
 * with the batch, and one summary per batch, tagged with the user, for the list of the user's batch edits.
 *
 * @internal
 */
final class GridBatchUndoService
{
    private const string TMP_STORE_PREFIX = 'admin_grid_batch_undo_';

    private const string BATCH_ID_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/';

    public static function isValidBatchId(mixed $batchId): bool
    {
        return is_string($batchId) && preg_match(self::BATCH_ID_PATTERN, $batchId) === 1;
    }

    public static function buildVersionNote(string $batchId): string
    {
        return 'Batch edit ' . $batchId;
    }

    /**
     * The version that holds the stored state of the element, or null when there is none.
     */
    public function findCurrentVersionId(DataObject\Concrete|Asset $element): ?int
    {
        $versions = new Version\Listing();
        $versions->setCondition(
            'cid = ? AND ctype = ? AND versionCount = ?',
            [$element->getId(), ElementService::getElementType($element), $element->getVersionCount()]
        );
        $versions->setOrderKey('id');
        $versions->setOrder('DESC');
        $versions->setLimit(1);

        $version = $versions->current();

        return $version instanceof Version ? $version->getId() : null;
    }

    /**
     * A batch id that another user already used is not taken over.
     */
    public function canRecord(string $batchId, User $user): bool
    {
        $batchSummary = TmpStore::get(self::buildBatchSummaryId($batchId))?->getData();

        return !is_array($batchSummary) || $batchSummary['userId'] === $user->getId();
    }

    public function record(
        string $batchId,
        DataObject\Concrete|Asset $element,
        ?int $previousVersionId,
        User $user,
        GridBatchEditDescription $description,
    ): void {
        $elementType = ElementService::getElementType($element);

        TmpStore::set(
            self::buildTmpStoreId($batchId, $elementType, $element->getId()),
            [
                'userId' => $user->getId(),
                'previousVersionId' => $previousVersionId,
                'batchVersionCount' => $element->getVersionCount(),
            ],
            self::buildBatchTag($batchId),
        );

        $batchSummaryId = self::buildBatchSummaryId($batchId);
        $batchSummary = TmpStore::get($batchSummaryId)?->getData();
        if (!is_array($batchSummary)) {
            $batchSummary = [
                'userId' => $user->getId(),
                'elementType' => $elementType,
                'className' => $element instanceof DataObject\Concrete ? $element->getClassName() : null,
                'fieldName' => $description->fieldName,
                'language' => $description->language,
                'operation' => $description->operation,
                'createdAt' => time(),
                'elementCount' => 0,
            ];
        }
        $batchSummary['elementCount']++;

        TmpStore::set($batchSummaryId, $batchSummary, self::buildUserTag($user));
    }

    /**
     * The batch edits of the user that still have elements to undo, the latest first.
     *
     * @return list<array{batchId: string, elementType: string, className: ?string, fieldName: string, language: ?string, operation: string, createdAt: int, elementCount: int, pendingElementIds: list<int>}>
     */
    public function listBatchEdits(User $user): array
    {
        $batchEdits = [];

        foreach (TmpStore::getIdsByTag(self::buildUserTag($user)) as $batchSummaryId) {
            $batchSummary = TmpStore::get($batchSummaryId)?->getData();
            if (!is_array($batchSummary) || $batchSummary['userId'] !== $user->getId()) {
                continue;
            }

            $batchId = substr($batchSummaryId, strlen(self::TMP_STORE_PREFIX));
            $pendingElementIds = $this->findPendingElementIds($batchId, $batchSummary['elementType']);
            if ($pendingElementIds === []) {
                TmpStore::delete($batchSummaryId);

                continue;
            }

            $batchEdits[] = [
                'batchId' => $batchId,
                'elementType' => $batchSummary['elementType'],
                'className' => $batchSummary['className'],
                'fieldName' => $batchSummary['fieldName'],
                'language' => $batchSummary['language'],
                'operation' => $batchSummary['operation'],
                'createdAt' => $batchSummary['createdAt'],
                'elementCount' => $batchSummary['elementCount'],
                'pendingElementIds' => $pendingElementIds,
            ];
        }

        usort($batchEdits, static fn (array $left, array $right): int => $right['createdAt'] <=> $left['createdAt']);

        return $batchEdits;
    }

    /**
     * Restores the version the batch edit started from.
     *
     * @throws Exception when the element cannot be restored, with a message for the user
     */
    public function undo(string $batchId, string $elementType, int $elementId, User $user): void
    {
        $tmpStoreId = self::buildTmpStoreId($batchId, $elementType, $elementId);
        $undoData = TmpStore::get($tmpStoreId)?->getData();

        if (!is_array($undoData) || $undoData['userId'] !== $user->getId()) {
            throw new Exception('There is no batch edit of this element to undo. The undo information may have expired.');
        }

        $element = ElementService::getElementById($elementType, $elementId, ['force' => true]);
        if (!$element instanceof DataObject\Concrete && !$element instanceof Asset) {
            throw new Exception('The element no longer exists.');
        }

        if ($element->getVersionCount() !== $undoData['batchVersionCount']) {
            throw new Exception('The element was changed after the batch edit. It is left as it is.');
        }

        $previousVersion = $undoData['previousVersionId'] !== null
            ? Version::getById($undoData['previousVersionId'])
            : null;
        if (!$previousVersion || $previousVersion->getCid() !== $elementId || $previousVersion->getCtype() !== $elementType) {
            throw new Exception('The version before the batch edit no longer exists.');
        }

        $restoredElement = $previousVersion->loadData();
        if (!$restoredElement instanceof DataObject\Concrete && !$restoredElement instanceof Asset) {
            throw new Exception('The version before the batch edit cannot be loaded.');
        }

        $this->assertAllowedToRestore($element, $restoredElement);

        $restoredElement->setUserModification($user->getId());
        if ($restoredElement instanceof DataObject\Concrete) {
            $restoredElement->setOmitMandatoryCheck(!$restoredElement->isPublished());
        }
        $restoredElement->save(['versionNote' => 'Undo of batch edit ' . $batchId]);

        TmpStore::delete($tmpStoreId);
    }

    /**
     * Restoring a version is a save of the restored state, so it needs the rights of that save and of the versions.
     */
    private function assertAllowedToRestore(ElementInterface $currentElement, ElementInterface $restoredElement): void
    {
        $isAllowed = $currentElement->isAllowed('versions');

        if ($currentElement instanceof Asset) {
            $isAllowed = $isAllowed && $currentElement->isAllowed('publish');
        } elseif ($currentElement instanceof DataObject\Concrete && $restoredElement instanceof DataObject\Concrete) {
            $isUnpublishing = $currentElement->isPublished() && !$restoredElement->isPublished();

            $isAllowed = $isAllowed
                && $currentElement->isAllowed('save')
                && (!$restoredElement->isPublished() || $currentElement->isAllowed('publish'))
                && (!$isUnpublishing || $currentElement->isAllowed('unpublish'));
        }

        if (!$isAllowed) {
            throw new Exception("Permission denied. You don't have the rights to restore this element.");
        }
    }

    /**
     * The elements of the batch whose undo information is still stored.
     *
     * @return list<int>
     */
    private function findPendingElementIds(string $batchId, string $elementType): array
    {
        $elementIdPrefix = self::TMP_STORE_PREFIX . $batchId . '_' . $elementType . '_';
        $pendingElementIds = [];

        foreach (TmpStore::getIdsByTag(self::buildBatchTag($batchId)) as $tmpStoreId) {
            if (str_starts_with($tmpStoreId, $elementIdPrefix)) {
                $pendingElementIds[] = (int) substr($tmpStoreId, strlen($elementIdPrefix));
            }
        }
        sort($pendingElementIds);

        return $pendingElementIds;
    }

    private static function buildTmpStoreId(string $batchId, string $elementType, int $elementId): string
    {
        return self::TMP_STORE_PREFIX . $batchId . '_' . $elementType . '_' . $elementId;
    }

    private static function buildBatchSummaryId(string $batchId): string
    {
        return self::TMP_STORE_PREFIX . $batchId;
    }

    private static function buildBatchTag(string $batchId): string
    {
        return self::TMP_STORE_PREFIX . $batchId;
    }

    private static function buildUserTag(User $user): string
    {
        return self::TMP_STORE_PREFIX . 'user_' . $user->getId();
    }
}
