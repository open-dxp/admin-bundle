<?php

declare(strict_types=1);

namespace OpenDxp\Bundle\AdminBundle\Service\Element;

/**
 * @internal
 */
final readonly class CopyableElements
{
    /**
     * @param list<int> $ids
     */
    public function __construct(
        public array $ids,
        public bool $skipped,
    ) {
    }
}
