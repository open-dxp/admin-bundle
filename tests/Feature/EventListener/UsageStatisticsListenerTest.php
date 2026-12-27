<?php

declare(strict_types=1);

namespace OpenDxp\Bundle\AdminBundle\Tests\Feature\EventListener;

use Monolog\Handler\TestHandler;
use OpenDxp\Test\Factory\TestProductFactory;
use OpenDxp\Test\Factory\UserFactory;
use OpenDxp\TestFoundation\Browser;
use OpenDxp\TestFoundation\Container;

it('masks a password in the usage log', function (string $url, int $id, string $field) {
    $admin = UserFactory::new()
        ->admin()
        ->create();
    $handler = new TestHandler();
    Container::get('monolog.logger.admin_statistics')->pushHandler($handler);

    Browser::actingAs($admin)->put($url, [
        'body' => [
            'id' => $id,
            'data' => json_encode([$field => 'new-password']),
        ],
    ]);

    expect($handler->getRecords())
        ->toHaveCount(1)
        ->and($handler->getRecords()[0]->context[3])
        ->toHaveKey('data', sprintf('{"%s":"*************"}', $field));
})->with([
    'a user' => [
        '/admin/user/update',
        fn () => UserFactory::createOne()->getId(),
        'password',
    ],
    'a password field of a data object' => [
        '/admin/object/save?task=publish',
        fn () => TestProductFactory::createOne()->getId(),
        'customerPassword',
    ],
]);
