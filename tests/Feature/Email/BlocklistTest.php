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

use OpenDxp\Model\Tool\Email\Blocklist;
use OpenDxp\Test\Factory\UserFactory;
use OpenDxp\TestFoundation\Browser;
use Zenstruck\Browser\KernelBrowser;

function sendBlocklistAddress(string $action, string $address): KernelBrowser
{
    return Browser::actingAs(UserFactory::new()->admin()->create())
        ->post('/admin/email/blocklist?xaction=' . $action, [
            'ajax' => true,
            'body' => ['data' => json_encode(['address' => $address])],
        ]);
}

it('blocks the address that was entered', function (string $entered, string $blocked) {
    sendBlocklistAddress('create', $entered)->assertSuccessful();

    expect(Blocklist::getByAddress($blocked))->not->toBeNull();
})->with([
    'an apostrophe' => ["o'brien@example.org", "o'brien@example.org"],
    'a slash' => ['sales/emea@example.org', 'sales/emea@example.org'],
    'a domain with an umlaut' => ['info@müller.example', 'info@xn--mller-kva.example'],
    'spaces around it' => [' jane@example.org ', 'jane@example.org'],
    'a no-break space in front' => ["\u{a0}jane@example.org", 'jane@example.org'],
]);

it('rejects an invalid address', function (string $entered, string $similar) {
    sendBlocklistAddress('create', $entered)
        ->assertJsonMatches('success', false)
        ->assertJsonMatches('message', 'email_address_invalid');

    expect(Blocklist::getByAddress($similar))->toBeNull();
})->with([
    'a space' => ['jane doe@example.org', 'janedoe@example.org'],
    'an umlaut before the at sign' => ['jürgen@example.org', 'jurgen@example.org'],
]);

it('removes an address from the blocklist', function () {
    $entry = new Blocklist();
    $entry->setAddress('sales/emea@example.org');
    $entry->save();

    sendBlocklistAddress('destroy', 'sales/emea@example.org')->assertSuccessful();

    expect(Blocklist::getByAddress('sales/emea@example.org'))->toBeNull();
});
