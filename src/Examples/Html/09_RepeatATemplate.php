<?php

declare(strict_types=1);

/**
 * Build a list from data, cloning the content of a <template>.
 */

use CN\PHTML\HTMLParser;

require __DIR__ . '/../../../vendor/autoload.php';

$page = (new HTMLParser())->parse(<<<'HTML'
    <ul id="users"></ul>
    <template id="user-item">
        <li class="user"><strong class="name"></strong> <a class="profile">profile</a></li>
    </template>
    HTML);

$users = [
    ['login' => 'ann', 'name' => 'Ann', 'admin' => true],
    ['login' => 'bob smith', 'name' => 'Bob <Smith>', 'admin' => false],
];

$list = $page->findOne('#users');
$template = $page->findOne('#user-item');
$model = $template->findOne('li');

// The template is only the model: leave it out of the output.
$template->remove();

foreach ($users as $user) {
    // A clone is a deep copy, detached from the original.
    $item = clone $model;
    $item->findOne('.name')->setText($user['name']);
    $item->findOne('.profile')->setAttribute('href', '/users/' . rawurlencode($user['login']));

    if ($user['admin']) {
        $item->addClass('admin');
    }

    $list->append($item);
}

echo $page, PHP_EOL;
