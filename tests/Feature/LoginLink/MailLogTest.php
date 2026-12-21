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

namespace OpenDxp\Bundle\AdminBundle\Tests\Feature\LoginLink;

use OpenDxp\Mail;
use OpenDxp\Model\Tool\Email\Log;
use OpenDxp\Test\Factory\UserFactory;

function loggedText(Mail $mail): string
{
    return (string) Log::getById($mail->getLastLogEntry()->getId())->getTextLog();
}

function loginToken(Mail $mail): string
{
    preg_match('/token=([^&\s]+)/', (string) $mail->getTextBody(), $match);

    return $match[1];
}

beforeEach(function () {
    $this->user = UserFactory::createOne(['email' => 'login-link@example.test']);
});

it('logs the invitation without its login link', function () {
    $mail = $this->invitationFrom('attacker.example', $this->user);

    expect(loggedText($mail))->toContain('***')->not->toContain(loginToken($mail));
});

it('logs the lost password mail without its login link', function () {
    $mail = $this->lostPasswordMailFrom('attacker.example', $this->user);

    expect(loggedText($mail))->toContain('***')->not->toContain(loginToken($mail));
});
