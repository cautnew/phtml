<?php

declare(strict_types=1);

/**
 * Fill a form written in HTML with the values of a PHP array.
 */

use CN\PHTML\HTMLParser;

require __DIR__ . '/../../../vendor/autoload.php';

$form = (new HTMLParser())->parse(<<<'HTML'
    <form method="post" action="/profile">
        <input type="text" name="name">
        <input type="email" name="email">
        <input type="checkbox" name="newsletter">
        <select name="country">
            <option value="br">Brazil</option>
            <option value="pt">Portugal</option>
        </select>
        <textarea name="bio"></textarea>
    </form>
    HTML);

$values = [
    'name' => 'Ann "the dev" Smith',
    'email' => 'ann@example.com',
    'newsletter' => true,
    'country' => 'pt',
    'bio' => 'Likes <PHP> & HTML',
];

foreach ($form->find('input[type=text], input[type=email]') as $input) {
    $input->setAttribute('value', $values[$input->getName()] ?? '');
}

$form->findOne('input[name=newsletter]')->setAttribute('checked', $values['newsletter']);

foreach ($form->find('select[name=country] option') as $option) {
    $option->setAttribute('selected', $option->getAttribute('value') === $values['country']);
}

$form->findOne('textarea[name=bio]')->setText($values['bio']);

// Quotes and markup in the values are escaped.
echo $form, PHP_EOL;
