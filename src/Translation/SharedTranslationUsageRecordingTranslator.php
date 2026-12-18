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

namespace OpenDxp\Bundle\AdminBundle\Translation;

use OpenDxp\Model\Translation;
use Symfony\Component\HttpKernel\CacheWarmer\WarmableInterface;
use Symfony\Component\Translation\MessageCatalogueInterface;
use Symfony\Component\Translation\TranslatorBagInterface;
use Symfony\Contracts\Translation\LocaleAwareInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Decorates the translator to record which shared translations are rendered in editmode.
 * The translated output is never modified.
 *
 * @internal
 */
final class SharedTranslationUsageRecordingTranslator implements TranslatorInterface, TranslatorBagInterface, LocaleAwareInterface, WarmableInterface
{
    /**
     * @var array<string, bool>
     */
    private array $isSharedTranslationDomainCache = [];

    public function __construct(
        private readonly TranslatorInterface&TranslatorBagInterface&LocaleAwareInterface $translator,
        private readonly SharedTranslationUsageCollector $usageCollector
    ) {
    }

    public function trans(string $id, array $parameters = [], ?string $domain = null, ?string $locale = null): string
    {
        $translated = $this->translator->trans($id, $parameters, $domain, $locale);

        if ($this->usageCollector->isEnabled()) {
            $domain ??= Translation::DOMAIN_DEFAULT;
            if ($this->isSharedTranslationDomain($domain)) {
                $this->usageCollector->collect($domain, trim($id), $translated);
            }
        }

        return $translated;
    }

    public function getCatalogue(?string $locale = null): MessageCatalogueInterface
    {
        return $this->translator->getCatalogue($locale);
    }

    /**
     * @return MessageCatalogueInterface[]
     */
    public function getCatalogues(): array
    {
        return $this->translator->getCatalogues();
    }

    public function setLocale(string $locale): void
    {
        $this->translator->setLocale($locale);
    }

    public function getLocale(): string
    {
        return $this->translator->getLocale();
    }

    /**
     * @return string[]
     */
    public function warmUp(string $cacheDir, ?string $buildDir = null): array
    {
        if ($this->translator instanceof WarmableInterface) {
            return $this->translator->warmUp($cacheDir, $buildDir);
        }

        return [];
    }

    /**
     * Passes through all unknown calls onto the decorated translator.
     */
    public function __call(string $method, array $arguments): mixed
    {
        return $this->translator->{$method}(...$arguments);
    }

    private function isSharedTranslationDomain(string $domain): bool
    {
        if ($domain === Translation::DOMAIN_ADMIN) {
            return false;
        }

        return $this->isSharedTranslationDomainCache[$domain] ??= Translation::isAValidDomain($domain);
    }
}
