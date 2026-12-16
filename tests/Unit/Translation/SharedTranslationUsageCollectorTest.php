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

namespace OpenDxp\Bundle\AdminBundle\Tests\Unit\Translation;

use OpenDxp\Bundle\AdminBundle\Translation\SharedTranslationUsageCollector;

beforeEach(function () {
    $this->collector = new SharedTranslationUsageCollector();
});

it('collects nothing until it is enabled', function () {
    $this->collector->collect('messages', 'nav.home', 'Home');

    expect($this->collector->isEnabled())->toBeFalse()
        ->and($this->collector->getUsages())->toBe([]);
});

it('groups the rendered translations by domain and key', function () {
    $this->collector->enable();
    $this->collector->collect('messages', 'results', '1 result');
    $this->collector->collect('messages', 'results', '5 results');
    $this->collector->collect('messages', 'results', '5 results');
    $this->collector->collect('custom', 'results', 'Results');

    expect($this->collector->getUsages())->toBe([
        ['domain' => 'messages', 'key' => 'results', 'translations' => ['1 result', '5 results']],
        ['domain' => 'custom', 'key' => 'results', 'translations' => ['Results']],
    ]);
});

it('ignores empty keys and blank translations', function () {
    $this->collector->enable();
    $this->collector->collect('messages', '', 'Home');
    $this->collector->collect('messages', 'nav.empty', '  ');

    expect($this->collector->getUsages())->toBe([]);
});

it('keeps numeric translations as strings', function () {
    $this->collector->enable();
    $this->collector->collect('messages', 'year', '2026');

    expect($this->collector->getUsages()[0]['translations'])->toBe(['2026']);
});

it('limits the rendered variants per key', function () {
    $this->collector->enable();
    for ($count = 0; $count < 30; $count++) {
        $this->collector->collect('messages', 'results', $count . ' results');
    }

    expect($this->collector->getUsages()[0]['translations'])->toHaveCount(20);
});

it('is disabled and empty after a reset', function () {
    $this->collector->enable();
    $this->collector->collect('messages', 'nav.home', 'Home');
    $this->collector->reset();

    expect($this->collector->isEnabled())->toBeFalse()
        ->and($this->collector->getUsages())->toBe([]);
});
