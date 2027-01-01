<?php

declare(strict_types=1);

namespace OpenDxp\Bundle\AdminBundle\Service\Element;

use OpenDxp\Model\Element\Service;

/**
 * @internal
 */
final class CopyPermissionChecker
{
    /**
     * Returns the elements that the current user may copy. An element is left out together with everything below it.
     *
     * The result counts as skipped only when the user sees a left out element in the tree.
     *
     * @param 'asset'|'document'|'object' $type
     * @param list<int> $ids every parent before its children
     */
    public function getCopyableElements(string $type, array $ids): CopyableElements
    {
        $copyableIds = [];
        $skippedIds = [];
        $skipped = false;

        foreach ($ids as $id) {
            $element = Service::getElementById($type, $id);
            if (!$element) {
                continue;
            }

            if (isset($skippedIds[$element->getParentId()]) || !$element->isAllowed('view')) {
                $skippedIds[$id] = true;
                $skipped = $skipped || $element->isAllowed('list');

                continue;
            }

            $copyableIds[] = $id;
        }

        return new CopyableElements($copyableIds, $skipped);
    }
}
