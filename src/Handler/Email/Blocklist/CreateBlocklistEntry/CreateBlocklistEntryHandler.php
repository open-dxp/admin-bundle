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

namespace OpenDxp\Bundle\AdminBundle\Handler\Email\Blocklist\CreateBlocklistEntry;

use OpenDxp\Bundle\AdminBundle\Exception\AdminOperationFailedException;
use OpenDxp\Bundle\AdminBundle\Handler\Email\BlocklistPayload;
use OpenDxp\Model\Tool;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Exception\InvalidArgumentException;
use Symfony\Component\Mime\Exception\RfcComplianceException;

final class CreateBlocklistEntryHandler
{
    public function __invoke(BlocklistPayload $payload): CreateBlocklistEntryResult
    {
        $data = $payload->data;
        unset($data['id']);

        try {
            // The mailer compares the encoded address, in which a domain with an umlaut is ASCII.
            $data['address'] = (new Address($data['address'] ?? ''))->getEncodedAddress();
        } catch (InvalidArgumentException|RfcComplianceException $e) {
            throw new AdminOperationFailedException('email_address_invalid', previous: $e);
        }

        // MySQL treats ü and u as equal, so jürgen@example.org would block jurgen@example.org as well.
        if (!mb_check_encoding($data['address'], 'ASCII')) {
            throw new AdminOperationFailedException('email_address_invalid');
        }

        $address = new Tool\Email\Blocklist();
        $address->setValues($data);
        $address->save();

        return new CreateBlocklistEntryResult($address->getObjectVars());
    }
}
