<?php

declare(strict_types=1);

/**
 * Read and change attributes, classes and styles.
 */

use CN\PHTML\HTMLParser;

require __DIR__ . '/../../../vendor/autoload.php';

$page = (new HTMLParser())->parse(<<<'HTML'
    <form class="card legacy" data-state="draft">
        <input type="email" name="email" required>
        <button type="submit" disabled>Subscribe</button>
    </form>
    HTML);

$form = $page->findOne('form');
$input = $page->findOne('input');
$button = $page->findOne('button');

print_r($form->getAttributes());

$form->removeClass('legacy')
    ->addClass('shadow rounded')
    ->data('state', 'ready')            // data-state
    ->aria('label', 'Newsletter')       // aria-label
    ->setStyle('margin-top', '1rem')    // style
    ->setAttribute('action', '/subscribe?source=footer&lang=en');

// Boolean attributes take true or false.
$input->setAttribute('required', false)->setAttribute('autofocus', true);

$button->removeAttribute('disabled');

echo 'Has the class "card": ', $form->hasClass('card') ? 'yes' : 'no', PHP_EOL;
echo 'Button is disabled: ', $button->hasAttribute('disabled') ? 'yes' : 'no', PHP_EOL;

// Attribute values are escaped when rendered: & becomes &amp;.
echo $page, PHP_EOL;
