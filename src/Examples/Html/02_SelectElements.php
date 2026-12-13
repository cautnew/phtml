<?php

declare(strict_types=1);

/**
 * Find elements with CSS selectors.
 */

use CN\PHTML\Exceptions\InvalidSelectorException;
use CN\PHTML\HTMLParser;

require __DIR__ . '/../../../vendor/autoload.php';

$page = (new HTMLParser())->parse(<<<'HTML'
    <nav id="main-nav">
        <ul class="menu">
            <li class="active"><a href="/">Home</a></li>
            <li><a href="/docs">Docs</a></li>
            <li><a href="https://example.com" target="_blank">Partner</a></li>
        </ul>
    </nav>
    <footer><a href="mailto:contact@example.com">Contact</a></footer>
    HTML);

// findOne() returns the first match, in document order.
echo 'Active page: ', $page->findOne('#main-nav li.active > a')->text(), PHP_EOL;

// find() returns every match.
foreach ($page->find('a[href^="https://"],a[href^="mailto:"]') as $link) {
    echo 'Leaves the site: ', $link->getAttribute('href'), PHP_EOL;
}

foreach ($page->find('ul.menu li:not(.active) a') as $link) {
    echo 'Inactive item: ', $link->text(), PHP_EOL;
}

// A search can start at any tag.
echo 'Links in the footer: ', count($page->findOne('footer')->find('a')), PHP_EOL;

// When nothing matches, find() returns [] and findOne() returns null.
$tables = $page->find('table') ?? [];
$tableCount = count($tables);
echo 'Tables: ', $tableCount, PHP_EOL;
if ($tableCount > 0) {
    echo 'First table: ', $tables[0]->text() ?? 'none', PHP_EOL;
}

// A selector that is not valid CSS is reported.
try {
    $page->find('a >');
} catch (InvalidSelectorException $e) {
    echo $e->getMessage(), PHP_EOL;
}
