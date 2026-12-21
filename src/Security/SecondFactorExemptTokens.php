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

namespace OpenDxp\Bundle\AdminBundle\Security;

use OpenDxp\Model\Tool\TmpStore;

/**
 * @internal
 */
final class SecondFactorExemptTokens
{
    private const string ID_PREFIX = 'admin_login_link_';

    private const int LIFETIME = 86400;

    public function add(string $token): void
    {
        TmpStore::set($this->getId($token), true, null, self::LIFETIME);
    }

    public function consume(string $token): bool
    {
        $id = $this->getId($token);
        if (!TmpStore::get($id) instanceof TmpStore) {
            return false;
        }

        TmpStore::delete($id);

        return true;
    }

    private function getId(string $token): string
    {
        return self::ID_PREFIX . hash('sha256', $token);
    }
}
