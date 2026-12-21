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

namespace OpenDxp\Bundle\AdminBundle\EventListener;

use OpenDxp\Bundle\AdminBundle\Translation\SharedTranslationUsageCollector;
use OpenDxp\Bundle\CoreBundle\EventListener\Traits\ResponseInjectionTrait;
use OpenDxp\Event\BundleManager\PathsEvent;
use OpenDxp\Event\BundleManagerEvents;
use OpenDxp\Http\Request\Resolver\EditmodeResolver;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Makes the shared translations rendered on a document available in editmode, so that
 * they can be highlighted and opened in the translation editor.
 *
 * @internal
 */
final class SharedTranslationHighlightingListener implements EventSubscriberInterface
{
    use ResponseInjectionTrait;

    public const string USAGES_SCRIPT_ELEMENT_ID = 'opendxp_shared_translation_usages';

    private const string HIGHLIGHTER_SCRIPT_PATH = '/bundles/opendxpadmin/js/opendxp/document/edit/sharedTranslationHighlighter.js';

    public function __construct(
        private readonly EditmodeResolver $editmodeResolver,
        private readonly SharedTranslationUsageCollector $usageCollector
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            // after the firewall, so the admin user is known when resolving editmode
            KernelEvents::REQUEST => ['onKernelRequest', -1],
            // after the core editmode listener, which may wrap snippets in a <head>
            KernelEvents::RESPONSE => ['onKernelResponse', -10],
            BundleManagerEvents::EDITMODE_JS_PATHS => 'onEditmodeJsPaths',
        ];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        if ($this->editmodeResolver->isEditmode($event->getRequest())) {
            $this->usageCollector->enable();
        }
    }

    public function onKernelResponse(ResponseEvent $event): void
    {
        if (!$event->isMainRequest() || !$this->usageCollector->isEnabled()) {
            return;
        }

        $response = $event->getResponse();
        if ($this->isHtmlResponse($response)) {
            $usagesJson = json_encode(
                $this->usageCollector->getUsages(),
                JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR
            );

            $this->injectBeforeHeadEnd(
                $response,
                '<script type="application/json" id="' . self::USAGES_SCRIPT_ELEMENT_ID . '">' . $usagesJson . "</script>\n"
            );
        }

        $this->usageCollector->reset();
    }

    public function onEditmodeJsPaths(PathsEvent $event): void
    {
        $event->addPaths([self::HIGHLIGHTER_SCRIPT_PATH]);
    }
}
