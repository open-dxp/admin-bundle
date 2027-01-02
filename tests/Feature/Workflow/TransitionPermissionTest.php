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
namespace OpenDxp\Bundle\AdminBundle\Tests\Feature\Workflow;

use OpenDxp\Test\Elements;
use OpenDxp\Test\Factory\DocumentSnippetFactory;
use OpenDxp\Test\Factory\UserFactory;
use OpenDxp\Test\Workflows;
use OpenDxp\TestFoundation\Browser;
use OpenDxp\TestFoundation\Container;

it('applies a transition only for a user who may view the element', function (
    array $rights,
    int $status,
    bool $inReview,
) {
    $snippet = DocumentSnippetFactory::createOne();
    $user = UserFactory::new()
        ->withPermissions('documents')
        ->withDocumentWorkspace($snippet, 'list', ...$rights)
        ->create();

    Browser::actingAs($user)
        ->post('/admin/workflow/submit-workflow-transition', ['body' => [
            'ctype' => 'document',
            'cid' => $snippet->getId(),
            'workflowName' => 'test_review',
            'transition' => 'approve',
        ]])
        ->assertStatus($status);

    expect(Container::get(Workflows::class)->can(Elements::refresh($snippet), 'test_review', 'approve'))
        ->toBe($inReview);
})->with([
    'without view' => [[], 403, true],
    'with view, while the workflow denies saving' => [['view'], 200, false],
]);

it('applies a global action only for a user who may view the element', function (
    array $rights,
    int $status,
    bool $inReview,
) {
    $snippet = DocumentSnippetFactory::createOne();
    Container::get(Workflows::class)->apply($snippet, 'test_review', 'approve');
    $user = UserFactory::new()
        ->withPermissions('documents')
        ->withDocumentWorkspace($snippet, 'list', ...$rights)
        ->create();

    Browser::actingAs($user)
        ->post('/admin/workflow/submit-global-action', ['body' => [
            'ctype' => 'document',
            'cid' => $snippet->getId(),
            'workflowName' => 'test_review',
            'transition' => 'restart',
        ]])
        ->assertStatus($status);

    expect(Container::get(Workflows::class)->can(Elements::refresh($snippet), 'test_review', 'approve'))
        ->toBe($inReview);
})->with([
    'without view' => [[], 403, false],
    'with view' => [['view'], 200, true],
]);
