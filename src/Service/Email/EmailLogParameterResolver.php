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

namespace OpenDxp\Bundle\AdminBundle\Service\Email;

use OpenDxp\Model\Element\ElementInterface;
use OpenDxp\Model\User;

/**
 * Turns the parameters an email log stores back into the values a mail is rendered with:
 * a simple value stays as it is, an element reference becomes the element and a list becomes an array.
 */
final class EmailLogParameterResolver
{
    /**
     * @param array<mixed> $loggedParameters Entries as Tool\Email\Log::getParams() returns them
     * @param User|null $viewingUser Resolves only elements this user may view, all elements without a user
     *
     * @return array<int|string, mixed>
     */
    public function resolveParameters(array $loggedParameters, ?User $viewingUser = null): array
    {
        $parameters = [];
        foreach ($loggedParameters as $loggedParameter) {
            if (!is_array($loggedParameter) || !isset($loggedParameter['key'])) {
                continue;
            }

            $parameters[$loggedParameter['key']] = $this->resolveParameter($loggedParameter, $viewingUser);
        }

        return $parameters;
    }

    /**
     * @param array<string, mixed> $loggedParameter
     */
    public function resolveParameter(array $loggedParameter, ?User $viewingUser = null): mixed
    {
        if (isset($loggedParameter['children']) && is_array($loggedParameter['children'])) {
            return $this->resolveParameters($loggedParameter['children'], $viewingUser);
        }

        $data = $loggedParameter['data'] ?? null;
        if (!is_array($data)) {
            return null;
        }

        if (($data['type'] ?? null) === 'object') {
            return $this->resolveElement($data, $viewingUser);
        }

        $value = $data['value'] ?? null;

        return is_scalar($value) ? $value : null;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function resolveElement(array $data, ?User $viewingUser): ?ElementInterface
    {
        $className = $data['objectClass'] ?? null;
        $elementId = $data['objectId'] ?? null;

        if (!is_string($className) || !is_numeric($elementId)) {
            return null;
        }

        $className = ltrim($className, '\\');
        if (!is_subclass_of($className, ElementInterface::class)) {
            return null;
        }

        $element = $className::getById((int) $elementId);
        if (!$element instanceof ElementInterface) {
            return null;
        }

        if ($viewingUser instanceof User && !$element->isAllowed('view', $viewingUser)) {
            return null;
        }

        return $element;
    }
}
