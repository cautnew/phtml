<?php

declare(strict_types=1);

namespace CN\PHTML;

use CN\PHTML\Core\FRAGMENT;
use CN\PHTML\Parser\DocumentLoader;
use CN\PHTML\Parser\ElementFactory;
use CN\PHTML\Parser\NodeConverter;

/**
 * Converts an HTML string into PHTML objects, the counterpart of HTMLRenderer.
 *
 *     $list = (new HTMLParser())->parse('<ul><li>One</li></ul>');
 *
 * The HTML is read as a browser reads it (HTML5), so the output is equivalent to
 * the source but not necessarily identical: implied tags are added, names are
 * lowercased and attributes are reordered. It is not a sanitizer.
 */
final class HTMLParser
{
    private readonly DocumentLoader $loader;
    private readonly NodeConverter $converter;

    public function __construct(ElementFactory $factory = new ElementFactory())
    {
        $this->loader = new DocumentLoader();
        $this->converter = new NodeConverter($this->loader, $factory);
    }

    /**
     * @param string $html A complete document or a fragment, encoded in UTF-8.
     */
    public function parse(string $html): FRAGMENT
    {
        $fragment = new FRAGMENT();

        foreach ($this->converter->convertAll($this->loader->load($html)) as $node) {
            $fragment->append($node);
        }

        return $fragment;
    }
}
