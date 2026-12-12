<?php

declare(strict_types=1);

/**
 * Walk through the tree: children, text and parents.
 */

use CN\PHTML\Core\TAG;
use CN\PHTML\HTMLParser;

require __DIR__ . '/../../../vendor/autoload.php';

$page = (new HTMLParser())->parse(<<<'HTML'
    <main id="content">
        <article>
            <h1>Walking the <em>tree</em></h1>
            <p>Start at any <a href="/tags">tag</a>.</p>
        </article>
    </main>
    HTML);

/** Print the tags as an indented outline. */
function outline(TAG $tag, int $depth = 0): void
{
    foreach ($tag->children() as $child) {
        echo str_repeat('  ', $depth), $child->getTagType(), PHP_EOL;
        outline($child, $depth + 1);
    }
}

outline($page);

// childNodes() lists the text between the tags too.
foreach ($page->findOne('p')->childNodes() as $node) {
    echo $node instanceof TAG ? "tag:  <{$node->getTagType()}>" : "text: \"{$node}\"", PHP_EOL;
}

// text() joins the text of all descendants.
echo $page->findOne('h1')->text(), PHP_EOL;

// getParent() goes up. The top one is the FRAGMENT that parse() returned.
$path = [];

for ($tag = $page->findOne('a'); $tag !== null && $tag !== $page; $tag = $tag->getParent()) {
    array_unshift($path, $tag->getTagType());
}

echo implode(' > ', $path), PHP_EOL;
