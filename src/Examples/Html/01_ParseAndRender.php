<?php

declare(strict_types=1);

/**
 * Turn HTML into PHTML objects and render them back.
 */

use CN\PHTML\Core\TAG;
use CN\PHTML\HTMLParser;

require __DIR__ . '/../../../vendor/autoload.php';

$parser = new HTMLParser();

// A fragment: parse() returns the nodes inside a FRAGMENT, which has no tag of its own.
$fragment = $parser->parse('<H1 CLASS=title>Hello</H1><p>A paragraph without its end tag');

// The HTML is read as a browser reads it, so the output is normalized.
echo $fragment, PHP_EOL;

// Every element is an object of its own class.
foreach ($fragment->children() as $tag) {
    echo $tag::class, PHP_EOL;
}

// A complete document keeps its doctype and gets the missing <body>.
$document = $parser->parse(<<<'HTML'
    <!DOCTYPE html>
    <html lang="en">
    <head><title>Old title</title></head>
    <p>Hello</p>
    </html>
    HTML);

$document->findOne('title')->setText('New title');
$document->findOne('head')->append(TAG::meta('description', 'Edited with PHTML'));
$body = $document->find('body')[0];
$body->append(TAG::p()->setText('A new paragraph at the end of the body.'));
$body->append($fragment);

echo $document, PHP_EOL;
