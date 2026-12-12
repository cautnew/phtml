<?php

declare(strict_types=1);

/**
 * Read data out of HTML: the rows of a table become a PHP array.
 */

use CN\PHTML\HTMLParser;

require __DIR__ . '/../../../vendor/autoload.php';

$page = (new HTMLParser())->parse(<<<'HTML'
    <table id="products">
        <thead>
            <tr><th>Product</th><th>Price</th></tr>
        </thead>
        <tr data-sku="KB-01"><td><a href="/p/keyboard">Keyboard</a></td><td data-value="199.90">$199.90</td></tr>
        <tr data-sku="MS-02"><td><a href="/p/mouse">Mouse</a></td><td data-value="79.50">$79.50</td></tr>
    </table>
    HTML);

$products = [];

// The rows are inside a <tbody> that the parser added, as a browser does.
foreach ($page->find('#products > tbody > tr') as $row) {
    [$name, $price] = $row->children();

    $products[] = [
        'sku' => $row->getAttribute('data-sku'),
        'name' => $name->text(),
        'url' => $name->findOne('a')?->getAttribute('href'),
        'price' => (float) $price->getAttribute('data-value'),
    ];
}

echo json_encode($products, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), PHP_EOL;
