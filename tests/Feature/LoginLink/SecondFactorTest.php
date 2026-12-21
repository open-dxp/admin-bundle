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

use OpenDxp\Bundle\AdminBundle\Security\SecondFactorExemptTokens;
use OpenDxp\Mail;
use OpenDxp\Model\User;
use OpenDxp\Test\Factory\UserFactory;
use OpenDxp\TestFoundation\Browser;
use Symfony\Component\HttpFoundation\Response;
use Zenstruck\Browser\KernelBrowser;

use function Zenstruck\Foundry\faker;

function createUserWithSecondFactor(): User
{
    $user = UserFactory::createOne(['email' => faker()->unique()->safeEmail()]);
    $user->setTwoFactorAuthentication([
        'required' => true,
        'enabled' => true,
        'type' => 'google',
        'secret' => 'JBSWY3DPEHPK3PXP',
    ]);
    $user->save();

    return $user;
}

function getLoginLink(Mail $mail): string
{
    preg_match('#https?://\S+#', (string) $mail->getTextBody(), $matches);

    return $matches[0];
}

function getToken(string $link): ?string
{
    parse_str((string) parse_url($link, PHP_URL_QUERY), $query);

    return $query['token'] ?? null;
}

function visitLoginLink(string $link): KernelBrowser
{
    return Browser::start()->visit($link);
}

function getCurrentUserResponse(KernelBrowser $browser): Response
{
    return $browser
        ->interceptRedirects()
        ->visit('/admin/user/get-current-user')
        ->client()
        ->getResponse();
}

beforeEach(function () {
    $this->user = createUserWithSecondFactor();
});

it('asks for the second factor after a login with a lost password link', function () {
    $browser = visitLoginLink($this->lostPasswordLinkFrom('attacker.example', $this->user));

    expect((string) getCurrentUserResponse($browser)->headers->get('Location'))->toEndWith('/admin/login/2fa');
});

it('asks for the second factor after a login with an invitation link', function () {
    $browser = visitLoginLink(getLoginLink($this->invitationFrom('attacker.example', $this->user)));

    expect((string) getCurrentUserResponse($browser)->headers->get('Location'))->toEndWith('/admin/login/2fa');
});

it('opens the backend without the second factor through a login link of an administrator', function () {
    $browser = visitLoginLink($this->tokenLoginLinkFrom('attacker.example', $this->user));

    expect(getCurrentUserResponse($browser)->getStatusCode())->toBe(200);
});

it('asks for the second factor after a lost password link replaced a login link of an administrator', function () {
    $this->tokenLoginLinkFrom('attacker.example', $this->user);

    $browser = visitLoginLink($this->lostPasswordLinkFrom('attacker.example', $this->user));

    expect((string) getCurrentUserResponse($browser)->headers->get('Location'))->toEndWith('/admin/login/2fa');
});

it('skips the second factor only once for the same login link of an administrator', function () {
    $link = $this->tokenLoginLinkFrom('attacker.example', $this->user);
    visitLoginLink($link);

    expect((new SecondFactorExemptTokens())->consume((string) getToken($link)))->toBeFalse();
});
