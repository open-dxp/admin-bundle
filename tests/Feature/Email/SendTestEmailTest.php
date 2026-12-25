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

namespace OpenDxp\Bundle\AdminBundle\Tests\Feature\Email;

use OpenDxp\Test\Factory\DocumentEmailFactory;
use OpenDxp\Test\Factory\UserFactory;
use OpenDxp\TestFoundation\Browser;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mime\Address;

it('sends test emails to document recipients unless they are ignored', function (array $option, array $recipients) {
    $document = DocumentEmailFactory::createOne([
        'to' => 'customer@example.org',
        'cc' => 'boss@example.org',
        'bcc' => 'archive@example.org',
        'replyTo' => 'support@example.org',
    ]);
    $user = UserFactory::new()->admin()->create();
    $mailer = captureMails();

    Browser::actingAs($user)
        ->post('/admin/email/send-test-email', [
            'ajax' => true,
            'body' => [
                'emailType' => 'document',
                'documentPath' => $document->getRealFullPath(),
                'from' => 'shop@example.org',
                'to' => 'tester@example.org',
                'subject' => 'Test',
                ...$option,
            ],
        ])
        ->assertSuccessful();

    $addresses = static fn (array $list): array => array_map(
        static fn (Address $address): string => $address->getAddress(),
        $list,
    );

    expect($addresses(Envelope::create($mailer->sent[0])->getRecipients()))
        ->toEqualCanonicalizing($recipients)
        ->and($addresses($mailer->sent[0]->getReplyTo()))
        ->toContain('support@example.org');
})->with([
    'ignored' => [
        ['ignoreDocumentRecipients' => 'true'],
        ['tester@example.org'],
    ],
    'not ignored' => [
        ['ignoreDocumentRecipients' => 'false'],
        ['tester@example.org', 'customer@example.org', 'boss@example.org', 'archive@example.org'],
    ],
    'not mentioned' => [
        [],
        ['tester@example.org', 'customer@example.org', 'boss@example.org', 'archive@example.org'],
    ],
]);

it('sends a test email when the ignored recipients of the document are placeholders', function () {
    $document = DocumentEmailFactory::createOne(['to' => '%email%']);
    $user = UserFactory::new()->admin()->create();
    $mailer = captureMails();

    Browser::actingAs($user)
        ->post('/admin/email/send-test-email', [
            'ajax' => true,
            'body' => [
                'emailType' => 'document',
                'documentPath' => $document->getRealFullPath(),
                'to' => 'tester@example.org',
                'subject' => 'Test',
                'ignoreDocumentRecipients' => 'true',
            ],
        ])
        ->assertSuccessful();

    expect($mailer->sent[0]->getTo()[0]->getAddress())->toBe('tester@example.org');
});
