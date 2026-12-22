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

namespace OpenDxp\Bundle\AdminBundle\Tests\Factory;

use OpenDxp\Model\Asset\Video as VideoAsset;
use OpenDxp\Model\DataObject\Data\Video;
use OpenDxp\Model\DataObject\Fieldcollection;
use OpenDxp\Model\DataObject\Fieldcollection\Data\TestMediaSection;
use OpenDxp\Model\DataObject\TestMediaPage;
use OpenDxp\Test\Factory\AbstractDataObjectFactory;

/**
 * @extends AbstractDataObjectFactory<TestMediaPage>
 */
final class TestMediaPageFactory extends AbstractDataObjectFactory
{
    public static function class(): string
    {
        return TestMediaPage::class;
    }

    public static function video(VideoAsset $asset): Video
    {
        $video = new Video();
        $video->setType('asset');
        $video->setData($asset);

        return $video;
    }

    public function withVideoSection(VideoAsset $asset, string $language): static
    {
        return $this->withSection($language, ['video' => self::video($asset)]);
    }

    /**
     * @param array<string, mixed> $values
     */
    public function withSection(string $language, array $values): static
    {
        return $this->afterInstantiate(
            static function (TestMediaPage $page) use ($language, $values): void {
                $section = new TestMediaSection();

                foreach ($values as $field => $value) {
                    $section->set($field, $value, $language);
                }

                $sections = $page->getSections() ?? new Fieldcollection([], 'sections');
                $sections->add($section);
                $page->setSections($sections);
            }
        );
    }
}
