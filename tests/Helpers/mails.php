<?php

declare(strict_types=1);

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
