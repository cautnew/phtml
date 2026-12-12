<?php

namespace CN\PHTML\Tests;

use CN\PHTML\Core\A;
use CN\PHTML\Core\BR;
use CN\PHTML\Core\DIV;
use CN\PHTML\Core\FRAGMENT;
use CN\PHTML\Core\LI;
use CN\PHTML\Core\TAG;
use CN\PHTML\Core\TR;
use CN\PHTML\Exceptions\ParametersNotAllowedException;
use CN\PHTML\HTMLParser;
use CN\PHTML\Parser\ElementFactory;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class HTMLParserTest extends TestCase
{
    private function parse(string $html): FRAGMENT
    {
        return (new HTMLParser())->parse($html);
    }

    /** The first node of the parsed HTML. */
    private function first(string $html): TAG
    {
        return $this->parse($html)->getAppendList()[0];
    }

    private function assertParsedAs(string $expected, string $html): void
    {
        $this->assertSame($expected, (string) $this->parse($html));
    }

    public function testFragmentBecomesTagObjects(): void
    {
        $fragment = $this->parse('<div class="card" id="a"><p>Olá <b>mundo</b></p></div><br>tail');

        $this->assertSame('<div class="card" id="a"><p>Olá <b>mundo</b></p></div><br />tail', (string) $fragment);

        [$div, $br, $tail] = $fragment->getAppendList();
        $this->assertInstanceOf(DIV::class, $div);
        $this->assertInstanceOf(BR::class, $br);
        $this->assertSame('tail', $tail);
        $this->assertSame($fragment, $div->getParent());
        $this->assertSame($div, $div->getAppendList()[0]->getParent());
        $this->assertSame(['card'], $div->getClassList());
        $this->assertSame('a', $div->getId());
    }

    public function testCompleteDocument(): void
    {
        $this->assertParsedAs(
            "<!DOCTYPE html>\n<html lang=\"pt-BR\"><head><meta charset=\"utf-8\" /><title>Olá &amp; tchau</title></head><body><h1>Oi</h1></body></html>",
            "<!doctype html>\n<html lang=pt-BR><head><meta charset=utf-8><title>Olá & tchau</title></head><body><h1>Oi</h1></body></html>"
        );
    }

    public function testDoctypeIdentifiersAreKept(): void
    {
        $doctype = '<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Strict//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-strict.dtd">';

        $this->assertStringStartsWith("{$doctype}\n<html>", (string) $this->parse($doctype . '<p>a</p>'));
    }

    public function testByteOrderMarkIsIgnored(): void
    {
        $this->assertStringStartsWith("<!DOCTYPE html>\n<html>", (string) $this->parse("\xEF\xBB\xBF<!DOCTYPE html><p>a</p>"));
        $this->assertParsedAs('<p>a</p>', "\xEF\xBB\xBF<p>a</p>");
    }

    public function testEmptyInput(): void
    {
        $this->assertParsedAs('', '');
    }

    public static function fragmentProvider(): iterable
    {
        yield 'table row' => ['<tr><td>a</td></tr>'];
        yield 'table cells' => ['<td>a</td><th>b</th>'];
        yield 'table head' => ['<thead><tr><th>h</th></tr></thead>'];
        yield 'caption' => ['<caption>c</caption>'];
        yield 'options' => ['<option value="">x</option><option value="1">y</option>'];
        yield 'list items' => ['<li>a</li><li>b</li>'];
        yield 'body only' => ['<body class="a">x</body>'];
        yield 'comments' => ['<!-- a --><div><!--b--></div><!--c-->'];
    }

    #[DataProvider('fragmentProvider')]
    public function testFragmentsKeepTheirElements(string $html): void
    {
        $this->assertParsedAs($html, $html);
    }

    public static function headAndBodyProvider(): iterable
    {
        yield 'head only' => ['<head><title>t</title></head>'];
        yield 'head and body' => ['<head><meta charset="utf-8" /></head><body>x</body>'];
        yield 'header inside body' => ['<body><header>x</header></body>'];
        yield 'commented head' => ['<!-- <head> --><body>x</body>'];
        yield 'empty body' => ['<body></body>'];
    }

    #[DataProvider('headAndBodyProvider')]
    public function testImpliedHeadAndBodyAreNotAdded(string $html): void
    {
        $this->assertParsedAs($html, $html);
    }

    public function testAnImpliedBodyIsKeptWhenSomethingFollowsIt(): void
    {
        $this->assertParsedAs('<head></head><body></body><!-- c -->', '<head></head></body><!-- c -->');
    }

    public function testColumnFragment(): void
    {
        $this->assertParsedAs('<col span="2" />', '<col span="2">');
    }

    public function testRowsAreNavigableObjects(): void
    {
        $this->assertInstanceOf(TR::class, $this->first('<tr><td>a</td></tr>'));
    }

    public function testConstructorDefaultsAreNotAdded(): void
    {
        $this->assertParsedAs('<form><button>Go</button><input /></form>', '<form><button>Go</button><input></form>');
    }

    public function testBooleanAndEmptyAttributesAreKept(): void
    {
        $this->assertParsedAs(
            '<input disabled required /><div hidden></div><img src="a.png" alt="" /><script src="a.js" defer></script><a href="" title="">x</a>',
            '<input disabled required><div hidden></div><img src="a.png" alt=""><script defer src="a.js"></script><a href="" title="">x</a>'
        );
    }

    public function testAttributesWrittenWithAValueKeepItAndCanBeTurnedOff(): void
    {
        $input = $this->first('<input disabled="disabled">');
        $this->assertSame('<input disabled="disabled" />', (string) $input);

        $this->assertSame('<input />', (string) $input->setAttribute('disabled', false));
    }

    public function testEmptyIdNameAndHiddenKeywordsAreKept(): void
    {
        $this->assertParsedAs('<div id="" name=""></div>', '<div id="" name=""></div>');
        $this->assertParsedAs('<div hidden="until-found"></div>', '<div hidden="until-found"></div>');
    }

    public function testClassesAreASet(): void
    {
        $this->assertSame(['a', 'b', '0'], $this->first("<p class=\"  a\n b a 0 \">x</p>")->getClassList());
    }

    public function testDataAndAriaAttributes(): void
    {
        $div = $this->first('<div data-user-id="7" data-empty aria-label="Menu">x</div>');

        $this->assertSame(['user-id' => '7', 'empty' => ''], $div->getDataAttributes());
        $this->assertSame(['label' => 'Menu'], $div->getAriaAttributes());
    }

    public function testAttributeValuesArePlainTextAndEscapedWhenRendered(): void
    {
        $html = '<a href="?a=1&amp;b=2" title="&quot;q&quot; &lt;b&gt;">x</a>';
        $link = $this->first($html);

        $this->assertInstanceOf(A::class, $link);
        $this->assertSame('?a=1&b=2', $link->getParameters()['href']);
        $this->assertSame('"q" <b>', $link->getParameters()['title']);
        $this->assertSame($html, (string) $link);
    }

    public function testValuesCannotBreakOutOfTheMarkup(): void
    {
        $this->assertParsedAs(
            '<img alt="&quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt;" />',
            '<img alt=\'"><script>alert(1)</script>\'>'
        );
        $this->assertParsedAs(
            '<p>&lt;script&gt;alert(1)&lt;/script&gt; &amp; co</p>',
            '<p>&lt;script&gt;alert(1)&lt;/script&gt; &amp; co</p>'
        );

        $div = $this->first('<div></div>')->setRawAttribute('title', '" onclick="x');
        $this->assertSame('<div title="&quot; onclick=&quot;x"></div>', (string) $div);
    }

    public function testScriptAndStyleContentIsWrittenAsItIs(): void
    {
        $html = '<script>if (a < b && c) {}</script><style>a > b::after { content: "&amp;"; }</style>';

        $this->assertParsedAs($html, $html);
    }

    public function testSpecialNamesOfSetAttributeAreOrdinaryAttributesWhenParsed(): void
    {
        $html = '<div html="a" append="b" data="c" appendBefore="d">x</div>';

        $this->assertParsedAs('<div html="a" append="b" data="c" appendbefore="d">x</div>', $html);
    }

    public function testFrameworkAttributesAreKept(): void
    {
        $this->assertParsedAs(
            '<button @click="go()" :class="{a: b}" x-on:keyup.enter="x" #ref="" [value]="v">k</button>',
            '<button @click="go()" :class="{a: b}" x-on:keyup.enter="x" #ref [value]="v">k</button>'
        );
    }

    public function testSvgDoesNotUseHtmlClasses(): void
    {
        $html = '<svg viewBox="0 0 1 1"><title>t</title><a href="#x"><path d="M0"/></a><style>a&gt;b{}</style></svg>';
        $svg = $this->first($html);

        $this->assertSame(
            '<svg viewBox="0 0 1 1"><title>t</title><a href="#x"><path d="M0"></path></a><style>a&gt;b{}</style></svg>',
            (string) $svg
        );
        foreach ($svg->getAppendList() as $child) {
            $this->assertSame(TAG::class, $child::class);
        }
    }

    public function testLeadingLineBreaksOfPreformattedTextSurvive(): void
    {
        $html = "<pre>\n\nx</pre><textarea>\n\ny</textarea>";

        $this->assertParsedAs($html, $html);
        $this->assertSame(["\nx"], $this->first($html)->getAppendList());
    }

    public function testLineBreaksAreOnlyDoubledInHtmlElements(): void
    {
        $this->assertParsedAs("<listing>\n\nx</listing>", "<listing>\n\nx</listing>");
        $this->assertParsedAs("<svg><textarea>\nx</textarea></svg>", "<svg><textarea>\nx</textarea></svg>");
    }

    public static function templateProvider(): iterable
    {
        yield 'rows' => ['<template><tr><td>1</td></tr></template>'];
        yield 'nested' => ['<template><ul><li>a</li></ul><template><p>in</p></template></template>'];
        yield 'preformatted' => ["<template><pre>\n\nx</pre><textarea>\n\ny</textarea></template>"];
        yield 'nested preformatted' => ["<template><template><pre class=\"c\">\n\nx</pre></template></template>"];
        yield 'script mentioning pre' => ["<template><script>`<pre>\n`</script></template>"];
        yield 'head element before a cell' => ['<template><meta charset="utf-8" /><th><i></i></th></template>'];
        yield 'script before a row' => ['<template><script>"<li>"</script><tr></tr></template>'];
        yield 'text before a column' => ['<template>a<col /></template>'];
        yield 'head elements before a column' => ['<template> <title>t</title><col /></template>'];
    }

    #[DataProvider('templateProvider')]
    public function testTemplateContentIsKept(string $html): void
    {
        $this->assertParsedAs($html, $html);
    }

    public function testTableTagsInCommentsAndValuesDoNotSplitATemplate(): void
    {
        $this->assertParsedAs(
            '<template><!-- <tr> --><meta content="&lt;td&gt;" /><col /></template>',
            '<template><!-- <tr> --><meta content="<td>"><col></template>'
        );
    }

    public function testTemplateContentIsNavigable(): void
    {
        $template = $this->first('<template><tr><td>1</td></tr></template>');

        $this->assertInstanceOf(TR::class, $template->getAppendList()[0]);
    }

    public function testElementsWithoutAClassOfTheirOwn(): void
    {
        $html = '<user-card name="ann">x</user-card><keygen />';
        $fragment = $this->parse('<user-card name="ann">x</user-card><keygen>');

        $this->assertSame($html, (string) $fragment);
        $this->assertSame(TAG::class, $fragment->getAppendList()[0]::class);
        $this->assertFalse($fragment->getAppendList()[1]->isAllowContent());
    }

    public function testCustomElementClasses(): void
    {
        $parser = new HTMLParser(new ElementFactory(['user-card' => UserCard::class]));
        $card = $parser->parse('<user-card>x</user-card>')->getAppendList()[0];

        $this->assertInstanceOf(UserCard::class, $card);
        $this->assertSame('<user-card>x</user-card>', (string) $card);
    }

    public function testCustomElementClassesMustBeTags(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new ElementFactory(['user-card' => \stdClass::class]);
    }

    public function testEveryElementClassIsUsedByTheParser(): void
    {
        $notElements = ['TAG', 'NONCONTENTTAG', 'FRAGMENT', 'INPUT_TEXT', 'INPUT_HIDDEN', 'INPUT_SUBMIT'];
        $factory = new ElementFactory();
        $document = \Dom\HTMLDocument::createEmpty();

        foreach (glob(__DIR__ . '/../src/Core/*.php') as $file) {
            $short = basename($file, '.php');
            if (in_array($short, $notElements, true)) {
                continue;
            }

            $name = ['TAG_OBJECT' => 'object', 'VARIABLE' => 'var'][$short] ?? strtolower($short);

            $tag = $factory->createHtmlElement($name);
            $this->assertSame("CN\\PHTML\\Core\\{$short}", $tag::class);

            // Void and raw text elements must be the same ones the native serializer knows.
            $element = $document->createElement($name);
            $element->textContent = '<';
            $serialized = $document->saveHtml($element);
            $this->assertSame(str_contains($serialized, "</{$name}>"), $tag->isAllowContent(), $name);
            $this->assertSame(str_contains($serialized, "><</"), $tag->holdsRawText(), $name);
        }
    }

    public function testStyleAttributeIsKeptAndAcceptsAnyProperty(): void
    {
        $div = $this->first('<div style="color: red; font-family: \'A;B\'">x</div>');

        $div->setStyle('z-index', '2')->setStyle('--gap', '1px');

        $this->assertSame(
            '<div style="color: red; font-family: \'A;B\';z-index: 2;--gap: 1px;">x</div>',
            (string) $div
        );
    }

    public function testStylePropertyNamesAreStillValidated(): void
    {
        $this->expectException(ParametersNotAllowedException::class);

        $this->first('<div></div>')->setStyle('color: red; top', '1');
    }

    public function testTagsAddedByHandKeepTheirOwnRules(): void
    {
        $div = $this->first('<div></div>')->append(TAG::a('?a=1&amp;b=2', '<i>x</i>'));

        $this->assertSame('<div><a href="?a=1&amp;b=2"><i>x</i></a></div>', (string) $div);
    }

    public function testAppendingAFragmentAppendsItsNodes(): void
    {
        $ul = TAG::ul()->append($this->parse('<li>a</li><li>b</li>'));

        $this->assertSame('<ul><li>a</li><li>b</li></ul>', (string) $ul);
        $this->assertContainsOnlyInstancesOf(LI::class, $ul->getAppendList());
        $this->assertSame($ul, $ul->getAppendList()[0]->getParent());

        $ul->append($this->parse('<li>c</li>'), true);
        $this->assertSame('<ul><li>c</li></ul>', (string) $ul);
    }

    public function testAFragmentHasNoAttributes(): void
    {
        $this->expectException(ParametersNotAllowedException::class);

        $this->parse('<p>a</p>')->setAttribute('title', 'x');
    }

    public function testAFragmentCanBeAddedAroundATag(): void
    {
        $div = TAG::div()->appendBefore($this->parse('<hr><br>'))->appendAfter($this->parse('<hr>'));

        $this->assertSame('<hr /><br /><div></div><hr />', (string) $div);
    }

    public function testAFragmentAppendedToATitleReplacesItOnce(): void
    {
        $title = (new \CN\PHTML\Core\TITLE('old'))->append($this->parse('a<!---->b'));

        $this->assertSame('<title>a<!---->b</title>', (string) $title);
    }

    /** Sources that a browser reads differently from how they are written. */
    public static function messyHtmlProvider(): iterable
    {
        yield 'unclosed tags' => ['<ul><li>a<li>b</ul><p>one<p>two<div>three', 'body'];
        yield 'misnested formatting' => ['<p><b>bold <i>both</b> italic</i></p>', 'body'];
        yield 'block inside paragraph' => ['<p><div>x</div></p>', 'body'];
        yield 'uppercase and unquoted' => ['<DIV CLASS=a ID=b data-X=1>x</DIV>', 'body'];
        yield 'missing tbody' => ['<table><tr><td>1</td></tr></table>', 'body'];
        yield 'rows without table' => ['<tr><td>1<td>2', 'tbody'];
        yield 'entities' => ['<p title="&copy; &lt;x&gt;">&nbsp;&hellip;&#x1F600; a&b &notin; c</p>', 'body'];
        yield 'svg and math' => ['<svg viewBox="0 0 2 2"><foreignObject><div>x</div></foreignObject><use xlink:href="#a"/></svg><math><mi>y</mi></math>', 'body'];
        yield 'form controls' => ['<select><optgroup label="g"><option selected>a</optgroup></select><input type=checkbox checked><textarea>&lt;b&gt;</textarea>', 'body'];
        yield 'noscript and comments' => ["<noscript><p>n</p></noscript>\n<!-- <p>no</p> -->\n<div></div>", 'body'];
        yield 'carriage returns' => ["<p title=\"a&#13;b\">c&#13;d\r\ne</p>", 'body'];
        yield 'duplicated attributes' => ['<p a="1" a="2" class="x x">t</p>', 'body'];
    }

    public static function documentProvider(): iterable
    {
        yield 'implied html, head and body' => ['<!DOCTYPE html><title>t</title><p>x'];
        yield 'comments around html' => ["<!DOCTYPE html>\n<!-- a -->\n<html><body>x</body></html>\n<!-- b -->\n"];
        yield 'quirks document' => ['<html><body><p>x<table></table></body></html>'];
        yield 'realistic page' => [<<<'HTML'
            <!DOCTYPE html>
            <html lang="en">
              <head>
                <meta charset="utf-8">
                <meta name="viewport" content="width=device-width, initial-scale=1">
                <link rel="stylesheet" href="/app.css?v=1&amp;t=2">
                <style>.a > .b { color: red; }</style>
                <script type="module" src="/app.js" async></script>
              </head>
              <body class="d-flex">
                <nav aria-label="Main"><a href="/" class="brand">Home &raquo;</a></nav>
                <main id="content">
                  <form action="/save" method="post" novalidate>
                    <label for="q">Search</label> <input id="q" name="q" value="" autofocus>
                    <button type="submit">Go</button>
                  </form>
                  <pre>
              indented
            </pre>
                  <template id="row"><tr><td class="c"></td></tr></template>
                </main>
                <script>document.write('<\/p>');</script>
              </body>
            </html>
            HTML];
    }

    #[DataProvider('messyHtmlProvider')]
    public function testMessyFragmentsAreEquivalentAndStable(string $html, string $context): void
    {
        $output = (string) $this->parse($html);

        $this->assertSame($this->fragmentTree($html, $context), $this->fragmentTree($output, $context));
        $this->assertSame($output, (string) $this->parse($output));
    }

    #[DataProvider('documentProvider')]
    public function testDocumentsAreEquivalentAndStable(string $html): void
    {
        $output = (string) $this->parse($html);

        $this->assertSame($this->documentTree($html), $this->documentTree($output));
        $this->assertSame($output, (string) $this->parse($output));
    }

    public function testMarkupWrittenByTheLibraryComesBackUnchanged(): void
    {
        $page = new \CN\PHTML\Templates\HTML5();
        $page->setPageTitle('My page');
        $page->appendMetaTag(TAG::meta(charset: 'utf-8'));
        $page->appendToBody(TAG::table('table')
            ->append(TAG::caption(side: 'bottom', html: 'Users'))
            ->append(TAG::thead()->append(TAG::tr()->append(TAG::th(html: 'Name'))))
            ->append(TAG::tbody()->append(TAG::tr()->append(TAG::td(html: '0')))));
        $page->appendToBody((new \CN\PHTML\Core\INPUT_TEXT('c', 'i', 'n', 'Type here'))
            ->required()->data('role', 'main')->aria('label', 'Name')->setStyle('color', 'red'));
        $page->appendToBody(\CN\PHTML\BS\BS::alert(color: 'danger', html: 'Warning')->dismissible());
        $page->appendToBody(TAG::img('/a.png', '')->setAttribute('hidden', true));

        $html = $page->render();

        $this->assertSame($html, (string) $this->parse($html));
    }

    private function documentTree(string $html): array
    {
        $document = \Dom\HTMLDocument::createFromString($html, LIBXML_NOERROR, 'UTF-8');

        return array_map($this->tree(...), iterator_to_array($document->childNodes, false));
    }

    private function fragmentTree(string $html, string $context): array
    {
        $element = \Dom\HTMLDocument::createEmpty()->createElement($context);
        $element->innerHTML = $html;

        return array_map($this->tree(...), iterator_to_array($element->childNodes, false));
    }

    /** A comparable form of a DOM node: attribute order and repeated classes do not matter. */
    private function tree(\Dom\Node $node): array
    {
        if ($node instanceof \Dom\DocumentType) {
            return ['doctype', $node->name, $node->publicId, $node->systemId];
        }

        if (!$node instanceof \Dom\Element) {
            return [$node::class, $node->textContent];
        }

        $attributes = [];
        foreach ($node->attributes as $attribute) {
            $attributes[$attribute->name] = $attribute->name === 'class'
                ? implode(' ', array_unique(preg_split('/\s+/', $attribute->value, -1, PREG_SPLIT_NO_EMPTY)))
                : $attribute->value;
        }
        ksort($attributes);

        // The content of a template is only reachable serialized.
        $children = $node->localName === 'template'
            ? [$node->innerHTML]
            : array_map($this->tree(...), iterator_to_array($node->childNodes, false));

        return [$node->namespaceURI, $node->localName, $attributes, $children];
    }
}

class UserCard extends TAG
{
}
