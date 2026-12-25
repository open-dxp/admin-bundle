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

use OpenDxp\Bundle\AdminBundle\Tests\Application\Mailer\MockMailer;
use OpenDxp\Event\MailEvents;
use OpenDxp\Event\Model\MailEvent;

/**
 * Replaces the mailer of all further mails and returns the replacement.
 */
function captureMails(): MockMailer
{
    $mailer = new MockMailer();
    OpenDxp::getEventDispatcher()->addListener(
        MailEvents::PRE_SEND,
        static function (MailEvent $event) use ($mailer): void {
            $event->setArgument('mailer', $mailer);
        },
    );

    return $mailer;
}
