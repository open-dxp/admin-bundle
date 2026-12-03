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

namespace OpenDxp\Bundle\AdminBundle\Tests\Feature\DataObject;

use OpenDxp\Bundle\AdminBundle\Generator\PreviewGenerator;
use OpenDxp\Model\DataObject\ClassDefinition\LinkGeneratorInterface;
use OpenDxp\Model\DataObject\ClassDefinition\PreviewGeneratorInterface;
use OpenDxp\Model\DataObject\Concrete;
use OpenDxp\Test\Factory\SiteFactory;
use OpenDxp\Test\Factory\TestProductFactory;
use OpenDxp\TestFoundation\Container;
use OpenDxp\Translation\Translator;

final class SiteRecordingLinkGenerator implements LinkGeneratorInterface
{
    public static array $params = [];

    public function generate(object $object, array $params = []): string
    {
        self::$params = $params;

        return '/preview';
    }
}

it('hands main site to link generator when preview selects it', function () {
    SiteFactory::createOne(['mainDomain' => 'site.example']);
    $product = TestProductFactory::createOne();
    $product->getClass()->setLinkGeneratorReference(SiteRecordingLinkGenerator::class);

    $generator = new class extends PreviewGenerator {
        public function getPreviewConfig(Concrete $object): array
        {
            return [$this->getSitePreviewConfig($object)];
        }
    };
    $generator->setTranslator(Container::get(Translator::class));
    $generator->generatePreviewUrl($product, [PreviewGeneratorInterface::PARAMETER_SITE => '0']);

    expect(SiteRecordingLinkGenerator::$params[PreviewGeneratorInterface::PARAMETER_SITE])->toBeNull();
});
