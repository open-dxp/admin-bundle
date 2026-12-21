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
 * @copyright  Copyright (c) Pimcore GmbH (https://pimcore.com)
 * @copyright  Modification Copyright (c) OpenDXP (https://www.opendxp.io)
 * @license    https://www.gnu.org/licenses/gpl-3.0.html  GNU General Public License version 3 (GPLv3)
 */

namespace OpenDxp\Bundle\AdminBundle\Security\Authenticator;

use OpenDxp\Bundle\AdminBundle\Security\SecondFactorExemptTokens;
use OpenDxp\Security\User\User;
use OpenDxp\Tool\Authentication;
use OpenDxp\Tool\Session;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Attribute\AttributeBagInterface;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @internal
 */
class AdminTokenAuthenticator extends AdminAbstractAuthenticator
{
    public function __construct(
        EventDispatcherInterface $dispatcher,
        RouterInterface $router,
        TranslatorInterface $translator,
        private readonly SecondFactorExemptTokens $secondFactorExemptTokens,
    ) {
        parent::__construct($dispatcher, $router, $translator);
    }

    public function supports(Request $request): ?bool
    {
        return
            $request->attributes->get('_route') === self::OPENDXP_ADMIN_LOGIN_CHECK &&
            $request->query->has('token');
    }

    public function authenticate(Request $request): Passport
    {
        $token = $request->query->getString('token');
        $openDxpUser = Authentication::authenticateToken($token);

        if ($openDxpUser) {
            if ($this->secondFactorExemptTokens->consume($token)) {
                $openDxpUser->setTwoFactorAuthentication('required', false);
            }

            $userBadge = new UserBadge($openDxpUser->getUsername(), fn () => new User($openDxpUser));

            if ($request->query->get('reset')) {
                // save the information to session when the user want's to reset the password
                // this is because otherwise the old password is required

                Session::useBag($request->getSession(), static function (AttributeBagInterface $adminSession): void {
                    $adminSession->set('password_reset', true);
                });
            }

            return new SelfValidatingPassport($userBadge);
        }

        throw new AuthenticationException('Failed to authenticate with username and token');
    }
}
