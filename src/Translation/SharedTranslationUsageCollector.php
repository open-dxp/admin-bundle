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

use Symfony\Contracts\Service\ResetInterface;

/**
 * Collects the shared translations rendered during an editmode request, so that editmode
 * can highlight them and link them to the translation editor.
 *
 * @internal
 */
final class SharedTranslationUsageCollector implements ResetInterface
{
    private const int MAX_RENDERED_VARIANTS_PER_KEY = 20;

    private bool $enabled = false;

    /**
     * @var array<string, array{domain: string, key: string, translations: array<string, true>}>
     */
    private array $usages = [];

    public function enable(): void
    {
        $this->enabled = true;
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    public function collect(string $domain, string $key, string $renderedTranslation): void
    {
        if (!$this->enabled || $key === '' || trim($renderedTranslation) === '') {
            return;
        }

        $usageId = $domain . "\0" . $key;
        $this->usages[$usageId] ??= ['domain' => $domain, 'key' => $key, 'translations' => []];

        if (count($this->usages[$usageId]['translations']) < self::MAX_RENDERED_VARIANTS_PER_KEY) {
            $this->usages[$usageId]['translations'][$renderedTranslation] = true;
        }
    }

    /**
     * @return list<array{domain: string, key: string, translations: list<string>}>
     */
    public function getUsages(): array
    {
        $usages = [];
        foreach ($this->usages as $usage) {
            $usages[] = [
                'domain' => $usage['domain'],
                'key' => $usage['key'],
                'translations' => array_map('strval', array_keys($usage['translations'])),
            ];
        }

        return $usages;
    }

    public function reset(): void
    {
        $this->enabled = false;
        $this->usages = [];
    }
}
