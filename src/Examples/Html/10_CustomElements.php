<?php

declare(strict_types=1);

/**
 * Give custom elements their own class, with their own methods.
 */

use CN\PHTML\Examples\Html\ProductCard;
use CN\PHTML\HTMLParser;
use CN\PHTML\Parser\ElementFactory;

require __DIR__ . '/../../../vendor/autoload.php';

$parser = new HTMLParser(new ElementFactory(['product-card' => ProductCard::class]));

$page = $parser->parse(<<<'HTML'
    <section class="shop">
        <product-card data-price="200"><h3>Keyboard</h3><p class="price">$200.00</p></product-card>
        <product-card data-price="80"><h3>Mouse</h3><p class="price">$80.00</p></product-card>
    </section>
    HTML);

foreach ($page->find('product-card') as $card) {
    if ($card instanceof ProductCard && $card->price() > 100) {
        $card->applyDiscount(10);
    }
}

echo $page, PHP_EOL;
