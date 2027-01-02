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

namespace OpenDxp\Bundle\AdminBundle\Handler\Element\AddNote;

use OpenDxp\Model\Element;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

final class AddNoteHandler
{
    public function __invoke(AddNotePayload $payload): void
    {
        if (!Element\Service::getElementById($payload->ctype, $payload->cid)?->isAllowed('view')) {
            throw new AccessDeniedHttpException();
        }

        $note = new Element\Note();
        $note->setCid($payload->cid);
        $note->setCtype($payload->ctype);
        $note->setDate(time());
        $note->setTitle($payload->title);
        $note->setDescription($payload->description);
        $note->setType($payload->type);
        $note->setLocked(false);
        $note->save();
    }
}
