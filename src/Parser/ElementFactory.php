<?php

declare(strict_types=1);

namespace CN\PHTML\Parser;

use CN\PHTML\Core\A;
use CN\PHTML\Core\ABBR;
use CN\PHTML\Core\ADDRESS;
use CN\PHTML\Core\AREA;
use CN\PHTML\Core\ARTICLE;
use CN\PHTML\Core\ASIDE;
use CN\PHTML\Core\AUDIO;
use CN\PHTML\Core\B;
use CN\PHTML\Core\BASE;
use CN\PHTML\Core\BDI;
use CN\PHTML\Core\BDO;
use CN\PHTML\Core\BLOCKQUOTE;
use CN\PHTML\Core\BODY;
use CN\PHTML\Core\BR;
use CN\PHTML\Core\BUTTON;
use CN\PHTML\Core\CANVAS;
use CN\PHTML\Core\CAPTION;
use CN\PHTML\Core\CITE;
use CN\PHTML\Core\CODE;
use CN\PHTML\Core\COL;
use CN\PHTML\Core\COLGROUP;
use CN\PHTML\Core\DATA;
use CN\PHTML\Core\DATALIST;
use CN\PHTML\Core\DD;
use CN\PHTML\Core\DEL;
use CN\PHTML\Core\DETAILS;
use CN\PHTML\Core\DFN;
use CN\PHTML\Core\DIALOG;
use CN\PHTML\Core\DIV;
use CN\PHTML\Core\DL;
use CN\PHTML\Core\DT;
use CN\PHTML\Core\EM;
use CN\PHTML\Core\EMBED;
use CN\PHTML\Core\FIELDSET;
use CN\PHTML\Core\FIGCAPTION;
use CN\PHTML\Core\FIGURE;
use CN\PHTML\Core\FOOTER;
use CN\PHTML\Core\FORM;
use CN\PHTML\Core\H1;
use CN\PHTML\Core\H2;
use CN\PHTML\Core\H3;
use CN\PHTML\Core\H4;
use CN\PHTML\Core\H5;
use CN\PHTML\Core\H6;
use CN\PHTML\Core\HEAD;
use CN\PHTML\Core\HEADER;
use CN\PHTML\Core\HGROUP;
use CN\PHTML\Core\HR;
use CN\PHTML\Core\HTML;
use CN\PHTML\Core\I;
use CN\PHTML\Core\IFRAME;
use CN\PHTML\Core\IMG;
use CN\PHTML\Core\INPUT;
use CN\PHTML\Core\INS;
use CN\PHTML\Core\KBD;
use CN\PHTML\Core\LABEL;
use CN\PHTML\Core\LEGEND;
use CN\PHTML\Core\LI;
use CN\PHTML\Core\LINK;
use CN\PHTML\Core\MAIN;
use CN\PHTML\Core\MAP;
use CN\PHTML\Core\MARK;
use CN\PHTML\Core\MENU;
use CN\PHTML\Core\META;
use CN\PHTML\Core\METER;
use CN\PHTML\Core\NAV;
use CN\PHTML\Core\NOSCRIPT;
use CN\PHTML\Core\OL;
use CN\PHTML\Core\OPTGROUP;
use CN\PHTML\Core\OPTION;
use CN\PHTML\Core\OUTPUT;
use CN\PHTML\Core\P;
use CN\PHTML\Core\PARAM;
use CN\PHTML\Core\PICTURE;
use CN\PHTML\Core\PRE;
use CN\PHTML\Core\PROGRESS;
use CN\PHTML\Core\Q;
use CN\PHTML\Core\RP;
use CN\PHTML\Core\RT;
use CN\PHTML\Core\RUBY;
use CN\PHTML\Core\S;
use CN\PHTML\Core\SAMP;
use CN\PHTML\Core\SCRIPT;
use CN\PHTML\Core\SEARCH;
use CN\PHTML\Core\SECTION;
use CN\PHTML\Core\SELECT;
use CN\PHTML\Core\SLOT;
use CN\PHTML\Core\SMALL;
use CN\PHTML\Core\SOURCE;
use CN\PHTML\Core\SPAN;
use CN\PHTML\Core\STRONG;
use CN\PHTML\Core\STYLE;
use CN\PHTML\Core\SUB;
use CN\PHTML\Core\SUMMARY;
use CN\PHTML\Core\SUP;
use CN\PHTML\Core\TABLE;
use CN\PHTML\Core\TAG;
use CN\PHTML\Core\TAG_OBJECT;
use CN\PHTML\Core\TBODY;
use CN\PHTML\Core\TD;
use CN\PHTML\Core\TEMPLATE;
use CN\PHTML\Core\TEXTAREA;
use CN\PHTML\Core\TFOOT;
use CN\PHTML\Core\TH;
use CN\PHTML\Core\THEAD;
use CN\PHTML\Core\TIME;
use CN\PHTML\Core\TITLE;
use CN\PHTML\Core\TR;
use CN\PHTML\Core\TRACK;
use CN\PHTML\Core\U;
use CN\PHTML\Core\UL;
use CN\PHTML\Core\VARIABLE;
use CN\PHTML\Core\VIDEO;
use CN\PHTML\Core\WBR;
use InvalidArgumentException;
use ReflectionClass;

/**
 * Creates the empty PHTML object of an element found by HTMLParser.
 */
final class ElementFactory
{
    /** @var array<string, class-string<TAG>> Classes of the HTML elements, by tag name. */
    private const HTML_ELEMENTS = [
        'a' => A::class,
        'abbr' => ABBR::class,
        'address' => ADDRESS::class,
        'area' => AREA::class,
        'article' => ARTICLE::class,
        'aside' => ASIDE::class,
        'audio' => AUDIO::class,
        'b' => B::class,
        'base' => BASE::class,
        'bdi' => BDI::class,
        'bdo' => BDO::class,
        'blockquote' => BLOCKQUOTE::class,
        'body' => BODY::class,
        'br' => BR::class,
        'button' => BUTTON::class,
        'canvas' => CANVAS::class,
        'caption' => CAPTION::class,
        'cite' => CITE::class,
        'code' => CODE::class,
        'col' => COL::class,
        'colgroup' => COLGROUP::class,
        'data' => DATA::class,
        'datalist' => DATALIST::class,
        'dd' => DD::class,
        'del' => DEL::class,
        'details' => DETAILS::class,
        'dfn' => DFN::class,
        'dialog' => DIALOG::class,
        'div' => DIV::class,
        'dl' => DL::class,
        'dt' => DT::class,
        'em' => EM::class,
        'embed' => EMBED::class,
        'fieldset' => FIELDSET::class,
        'figcaption' => FIGCAPTION::class,
        'figure' => FIGURE::class,
        'footer' => FOOTER::class,
        'form' => FORM::class,
        'h1' => H1::class,
        'h2' => H2::class,
        'h3' => H3::class,
        'h4' => H4::class,
        'h5' => H5::class,
        'h6' => H6::class,
        'head' => HEAD::class,
        'header' => HEADER::class,
        'hgroup' => HGROUP::class,
        'hr' => HR::class,
        'html' => HTML::class,
        'i' => I::class,
        'iframe' => IFRAME::class,
        'img' => IMG::class,
        'input' => INPUT::class,
        'ins' => INS::class,
        'kbd' => KBD::class,
        'label' => LABEL::class,
        'legend' => LEGEND::class,
        'li' => LI::class,
        'link' => LINK::class,
        'listing' => PRE::class, // Obsolete, parsed like <pre>.
        'main' => MAIN::class,
        'map' => MAP::class,
        'mark' => MARK::class,
        'menu' => MENU::class,
        'meta' => META::class,
        'meter' => METER::class,
        'nav' => NAV::class,
        'noscript' => NOSCRIPT::class,
        'object' => TAG_OBJECT::class,
        'ol' => OL::class,
        'optgroup' => OPTGROUP::class,
        'option' => OPTION::class,
        'output' => OUTPUT::class,
        'p' => P::class,
        'param' => PARAM::class,
        'picture' => PICTURE::class,
        'pre' => PRE::class,
        'progress' => PROGRESS::class,
        'q' => Q::class,
        'rp' => RP::class,
        'rt' => RT::class,
        'ruby' => RUBY::class,
        's' => S::class,
        'samp' => SAMP::class,
        'script' => SCRIPT::class,
        'search' => SEARCH::class,
        'section' => SECTION::class,
        'select' => SELECT::class,
        'slot' => SLOT::class,
        'small' => SMALL::class,
        'source' => SOURCE::class,
        'span' => SPAN::class,
        'strong' => STRONG::class,
        'style' => STYLE::class,
        'sub' => SUB::class,
        'summary' => SUMMARY::class,
        'sup' => SUP::class,
        'table' => TABLE::class,
        'tbody' => TBODY::class,
        'td' => TD::class,
        'template' => TEMPLATE::class,
        'textarea' => TEXTAREA::class,
        'tfoot' => TFOOT::class,
        'th' => TH::class,
        'thead' => THEAD::class,
        'time' => TIME::class,
        'title' => TITLE::class,
        'tr' => TR::class,
        'track' => TRACK::class,
        'u' => U::class,
        'ul' => UL::class,
        'var' => VARIABLE::class,
        'video' => VIDEO::class,
        'wbr' => WBR::class,
    ];

    /** Void elements that have no class of their own. */
    private const OTHER_VOID_ELEMENTS = ['basefont', 'bgsound', 'frame', 'keygen'];

    /** Raw text elements that have no class of their own. */
    private const OTHER_RAW_TEXT_ELEMENTS = ['noembed', 'noframes', 'plaintext', 'xmp'];

    /** @var array<string, class-string<TAG>> */
    private array $elements;

    /**
     * @param array<string, class-string<TAG>> $customElements Extra or replacement
     *        classes by tag name, e.g. ['user-card' => UserCard::class]. Their
     *        constructors are not called.
     * @throws InvalidArgumentException If a class is not a TAG.
     */
    public function __construct(array $customElements = [])
    {
        foreach ($customElements as $name => $class) {
            if (!is_a($class, TAG::class, true)) {
                throw new InvalidArgumentException("The class of <{$name}> must extend " . TAG::class . '.');
            }
        }

        $this->elements = array_change_key_case($customElements) + self::HTML_ELEMENTS;
    }

    /** Create an empty element of the HTML namespace. */
    public function createHtmlElement(string $name): TAG
    {
        $tag = $this->instantiate($this->elements[$name] ?? TAG::class, $name);

        if (in_array($name, self::OTHER_VOID_ELEMENTS, true)) {
            $tag->setAllowContent(false);
        }

        if (in_array($name, self::OTHER_RAW_TEXT_ELEMENTS, true)) {
            $tag->setRawTextContent();
        }

        return $tag;
    }

    /** Create an empty SVG or MathML element: the rules of HTML do not apply to it. */
    public function createForeignElement(string $name): TAG
    {
        return $this->instantiate(TAG::class, $name);
    }

    /**
     * @param class-string<TAG> $class
     */
    private function instantiate(string $class, string $name): TAG
    {
        // Constructors add defaults, such as type="button", that the parsed HTML does not have.
        $tag = (new ReflectionClass($class))->newInstanceWithoutConstructor();

        return $tag->setTagType($name)->markAsParsed();
    }
}
