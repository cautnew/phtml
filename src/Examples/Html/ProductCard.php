<?php

declare(strict_types=1);

namespace CN\PHTML\Examples\Html;

use CN\PHTML\Core\TAG;

/**
 * The <product-card> element of 10_CustomElements.php, with behaviour of its own.
 */
final class ProductCard extends TAG
{
    public function price(): float
    {
        return (float) $this->getAttribute('data-price');
    }

    public function applyDiscount(int $percent): self
    {
        $price = $this->price() * (100 - $percent) / 100;

        $this->data('price', number_format($price, 2, '.', ''));
        $this->findOne('.price')?->setText('$' . number_format($price, 2));

        return $this->addClass('on-sale');
    }
}
