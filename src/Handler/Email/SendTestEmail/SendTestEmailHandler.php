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

namespace OpenDxp\Bundle\AdminBundle\Handler\Email\SendTestEmail;

use OpenDxp\Bundle\AdminBundle\Service\Admin\AdminUserContextInterface;
use OpenDxp\Bundle\AdminBundle\Service\Email\EmailLogParameterResolver;
use OpenDxp\Mail;
use OpenDxp\Model\Document;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Mime\Address;

final class SendTestEmailHandler
{
    public function __construct(
        private readonly EmailLogParameterResolver $emailLogParameterResolver,
        private readonly AdminUserContextInterface $userContext,
    ) {
    }

    public function __invoke(SendTestEmailPayload $payload): void
    {
        $mail = new Mail();

        if ($payload->emailType === 'text') {
            $mail->text(strip_tags($payload->content ?? ''));
        } elseif ($payload->emailType === 'html') {
            $mail->html($payload->content ?? '');
        } elseif ($payload->emailType === 'document') {
            $doc = Document::getByPath($payload->documentPath ?? '');

            if (!$doc instanceof Document\Email) {
                throw new BadRequestHttpException('Email document not found!');
            }

            if ($payload->ignoreDocumentRecipients) {
                $doc = clone $doc;
                $doc->setTo('')->setCc('')->setBcc('');
            }

            $mail->setDocument($doc);

            foreach ($payload->mailParameters ?? [] as $mailParameter) {
                if (!is_array($mailParameter) || empty($mailParameter['key'])) {
                    continue;
                }

                // A parameter pasted from an email log keeps its logged form, so elements and lists are restored
                if (isset($mailParameter['loggedParameter']) && is_array($mailParameter['loggedParameter'])) {
                    $mail->setParam(
                        $mailParameter['key'],
                        $this->emailLogParameterResolver->resolveParameter($mailParameter['loggedParameter'], $this->userContext->getAdminUser()),
                    );

                    continue;
                }

                $mail->setParam($mailParameter['key'], $mailParameter['value'] ?? null);
            }
        }

        if ($payload->from) {
            $addressArray = \OpenDxp\Helper\Mail::parseEmailAddressField($payload->from);
            if ($addressArray) {
                [$cleanedFromAddress] = $addressArray;
                $mail->from(new Address($cleanedFromAddress['email'], $cleanedFromAddress['name']));
            }
        }

        $toAddresses = \OpenDxp\Helper\Mail::parseEmailAddressField($payload->to);
        foreach ($toAddresses as $cleanedToAddress) {
            $mail->addTo($cleanedToAddress['email'], $cleanedToAddress['name']);
        }

        $mail->subject($payload->subject);
        $mail->setIgnoreDebugMode(true);
        $mail->send();
    }
}
