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

namespace OpenDxp\Bundle\AdminBundle\Tests\Feature\Element;

use Doctrine\DBAL\Exception\InvalidFieldNameException;
use OpenDxp;
use OpenDxp\Bundle\AdminBundle\Event\AdminEvents;
use OpenDxp\Bundle\AdminBundle\Handler\Element\GetNoteList\GetNoteListHandler;
use OpenDxp\Bundle\AdminBundle\Handler\Element\NoteListPayload;
use OpenDxp\Model\Element\Note;
use OpenDxp\Test\Factory\AssetFolderFactory;
use OpenDxp\TestFoundation\Container;
use Symfony\Component\EventDispatcher\GenericEvent;
use Symfony\Component\HttpFoundation\Request;

function createNote(string $type, string $title): Note
{
    $note = new Note();
    $note->setType($type);
    $note->setTitle($title);
    $note->setDescription('');
    $note->setDate(time());

    return $note;
}

it('takes the property of a date filter as a column name', function () {
    $filter = json_encode([[
        'type' => 'date',
        'operator' => 'eq',
        'property' => 'date` IS NOT NULL OR `date',
        'value' => '2026-01-01',
    ]]);

    $payload = NoteListPayload::fromRequest(Request::create('/', 'POST', ['filter' => $filter]));

    expect(fn () => Container::get(GetNoteListHandler::class)($payload))->toThrow(InvalidFieldNameException::class);
});

it('leaves out notes that a listener excludes before the list is loaded', function () {
    $folder = AssetFolderFactory::new()
        ->withNote(createNote('internal', 'Is this internal?'))
        ->withNote(createNote('seo', 'Is this public?'))
        ->create();

    OpenDxp::getEventDispatcher()->addListener(
        AdminEvents::NOTE_LIST_BEFORE_LIST_LOAD,
        static function (GenericEvent $event): void {
            $event->getArgument('list')->addConditionParam('`type` != ?', 'internal');
        },
    );

    $payload = NoteListPayload::fromRequest(Request::create('/', 'POST', [
        'cid' => $folder->getId(),
        'ctype' => 'asset',
        'filterText' => '?',
    ]));
    $result = Container::get(GetNoteListHandler::class)($payload);

    expect(array_column($result->data, 'title'))->toBe(['Is this public?'])
        ->and($result->total)->toBe(1);
});

it('returns the list that a listener changes after it was loaded', function () {
    $folder = AssetFolderFactory::new()
        ->withNote(createNote('seo', 'Title'))
        ->create();

    OpenDxp::getEventDispatcher()->addListener(
        AdminEvents::NOTE_LIST_AFTER_LIST_LOAD,
        static function (GenericEvent $event): void {
            $list = $event->getArgument('list');
            $list['data'][0]['title'] = sprintf('Asset %s', $event->getArgument('context')['cid']);
            $event->setArgument('list', $list);
        },
    );

    $payload = NoteListPayload::fromRequest(Request::create('/', 'POST', [
        'cid' => $folder->getId(),
        'ctype' => 'asset',
    ]));
    $result = Container::get(GetNoteListHandler::class)($payload);

    expect($result->data[0]['title'])->toBe("Asset {$folder->getId()}");
});
