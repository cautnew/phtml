<?php

declare(strict_types=1);

/**
 * Move, insert, wrap and remove elements.
 */

use CN\PHTML\Core\TAG;
use CN\PHTML\HTMLParser;

require __DIR__ . '/../../../vendor/autoload.php';

// Written without spaces between the tags, so that moving them leaves no blank lines.
$page = (new HTMLParser())->parse(
    '<h1>Tasks</h1>'
    . '<ul id="todo">'
    . '<li class="done">Write the parser</li>'
    . '<li>Open the pull request</li>'
    . '<li class="done">Write the tests</li>'
    . '<li class="obsolete">Add a dependency</li>'
    . '<li>Review the README</li>'
    . '</ul>'
    . '<ul id="done"></ul>'
);

$todo = $page->findOne('#todo');
$done = $page->findOne('#done');

// append() does not take a tag from where it is, so remove() it first.
foreach ($todo->find('.done') as $task) {
    $done->append($task->remove());
}

$todo->findOne('.obsolete')->remove();

// before(), after(), prepend() and replaceWith() move the tags they receive.
$todo->findOne('li:first-child')->before($todo->findOne('li:last-child'));

$page->findOne('h1')->after(TAG::p(html: 'Updated today.'));

// To wrap a tag, put the wrapper in its place and then the tag inside the wrapper.
$details = TAG::details();
$done->replaceWith($details);
$details->append(TAG::summary(html: 'Done'))->append($done);

// One top-level element per line.
echo implode(PHP_EOL, $page->childNodes()), PHP_EOL;
