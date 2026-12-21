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

/**
 * What a grid batch edit changed, so that the user can recognize the batch in the list of their batch edits.
 *
 * @internal
 */
final readonly class GridBatchEditDescription
{
    public const string OPERATION_SET = 'set';

    public const string OPERATION_APPEND = 'append';

    public const string OPERATION_REMOVE = 'remove';

    public function __construct(
        public string $fieldName,
        public string $operation,
        public ?string $language,
    ) {
    }
}
