<?php

namespace CN\PHTML\Tests;

use CN\PHTML\ArrayTAG;
use CN\PHTML\Core\A;
use CN\PHTML\Core\CAPTION;
use CN\PHTML\Core\DIV;
use CN\PHTML\Core\HTML;
use CN\PHTML\Core\INPUT_TEXT;
use CN\PHTML\Core\OPTION;
use CN\PHTML\Core\TAG;
use CN\PHTML\Exceptions\ParametersNotAllowedException;
use CN\PHTML\Templates\HTML5;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TagBehaviourTest extends TestCase
{
    public function testClassIdAndContent(): void
    {
        $div = new DIV('main box', 'box-1', 'Hello');

        $this->assertSame('<div class="main box" id="box-1">Hello</div>', (string) $div);
    }

    public function testClassesAreNotDuplicated(): void
    {
        $div = TAG::div()->addClass('a')->addClass('a b');

        $this->assertSame('<div class="a b"></div>', (string) $div);
    }

    public function testNestedTagsAndStrings(): void
    {
        $div = TAG::div(id: 'x');
        $div->append(TAG::p(html: 'one'))->append('two');

        $this->assertSame('<div id="x"><p>one</p>two</div>', (string) $div);
    }

    public function testArrayTagAppendsEveryElement(): void
    {
        $ul = TAG::ul()->append(new ArrayTAG([TAG::li(html: 'a'), TAG::li(html: 'b')]));

        $this->assertSame('<ul><li>a</li><li>b</li></ul>', (string) $ul);
    }

    public function testDataAriaBooleanAndStyleAttributes(): void
    {
        $input = (new INPUT_TEXT('c', 'i', 'n', 'Type here'))
            ->required()
            ->data('role', 'main')
            ->aria('label', 'Name')
            ->setStyle('color', 'red');

        $this->assertSame(
            '<input class="c" id="i" name="n" type="text" placeholder="Type here" style="color: red;" data-role="main" aria-label="Name" required />',
            (string) $input
        );
    }

    public function testNestedDataAndAriaArrays(): void
    {
        $div = TAG::div()->setDataAttributes(['a' => ['b' => '1']])->setAriaAttributes(['x' => ['y' => '2']]);

        $this->assertSame('<div data-a-b="1" aria-x-y="2"></div>', (string) $div);
    }

    public function testAppendBeforeAndAfterAreRenderedOutsideTheTag(): void
    {
        $div = TAG::div(html: 'x')->appendBefore('<!-- a -->')->appendAfter('<!-- b -->');

        $this->assertSame('<!-- a --><div>x</div><!-- b -->', (string) $div);
    }

    public function testDisallowedStyleThrows(): void
    {
        $this->expectException(ParametersNotAllowedException::class);

        TAG::div()->setStyle('not-a-property', '1');
    }

    public function testImageIsAVoidTag(): void
    {
        $this->assertSame('<img class="logo" src="a.png" alt="Logo" />', (string) TAG::img('a.png', 'Logo', 'logo'));
    }

    public function testLinkTargetBlankAddsRel(): void
    {
        $a = (new A('/home', 'Home'))->target('_blank');

        $this->assertSame('<a href="/home" target="_blank" rel="noopener noreferrer">Home</a>', (string) $a);
    }

    public function testOptionHelpers(): void
    {
        $option = (new OPTION('1', 'One'))->selected();

        $this->assertSame('<option value="1" selected>One</option>', (string) $option);
    }

    public function testSelectWithOptions(): void
    {
        $select = TAG::select(name: 'n')->append(TAG::option('1', 'One'))->append(TAG::option('2', 'Two'));

        $this->assertSame('<select name="n"><option value="1">One</option><option value="2">Two</option></select>', (string) $select);
    }

    public function testTableStructure(): void
    {
        $table = TAG::table()
            ->append(new CAPTION(side: 'bottom', html: 'Sales'))
            ->append(TAG::thead()->append(TAG::tr()->append(TAG::th(html: 'Name'))))
            ->append(TAG::tbody()->append(TAG::tr()->append(TAG::td(html: 'Ann'))));

        $this->assertSame(
            '<table><caption style="caption-side: bottom;">Sales</caption><thead><tr><th>Name</th></tr></thead><tbody><tr><td>Ann</td></tr></tbody></table>',
            (string) $table
        );
    }

    public function testTitleKeepsASingleText(): void
    {
        $title = TAG::tagTitle('First');
        $title->setTitle('Second');

        $this->assertSame('<title>Second</title>', (string) $title);
    }

    public function testHtmlRendersDoctype(): void
    {
        $html = (new HTML())->setLang('en');

        $this->assertSame("<!DOCTYPE html>\n<html lang=\"en\"></html>", (string) $html);
    }

    public function testMetaUsesContentAttribute(): void
    {
        $this->assertSame('<meta name="viewport" content="width=device-width" />', (string) TAG::meta('viewport', 'width=device-width'));
    }

    public function testFormAndLabel(): void
    {
        $form = TAG::form(action: '/save', method: 'post')
            ->append(TAG::label(for: 'n', html: 'Name'))
            ->append(new INPUT_TEXT(id: 'n', name: 'n'));

        $this->assertSame(
            '<form action="/save" method="post"><label for="n">Name</label><input id="n" name="n" type="text" /></form>',
            (string) $form
        );
    }

    public function testZeroIsARealValue(): void
    {
        $this->assertSame('<td>0</td>', (string) TAG::td(html: '0'));
        $this->assertSame('<div class="0" id="0" tabindex="0">0</div>', (string) TAG::div('0', '0', '0', tabindex: 0));
        $this->assertSame(
            '<input name="0" type="number" value="0" min="0" />',
            (string) TAG::input(name: '0', value: '0', type: 'number', min: 0)
        );
        $this->assertSame('0<p></p>0', (string) TAG::p()->appendBefore('0')->appendAfter('0'));
    }

    public function testZeroPageTitleIsRendered(): void
    {
        $page = (new HTML5())->setPageTitle('0');

        $this->assertStringContainsString('<title>0</title>', (string) $page);
    }

    public function testEmptyAltAndValueAreKept(): void
    {
        $this->assertSame('<img src="/a.png" alt="" />', (string) TAG::img('/a.png', ''));
        $this->assertSame('<option value="">Select</option>', (string) TAG::option('', 'Select'));
        $this->assertSame('<img alt="" />', (string) TAG::img()->setAttribute('alt', ''));
        $this->assertSame('<param name="a" value="" />', (string) TAG::param('a', ''));
    }

    public function testOtherEmptyValuesAreStillIgnored(): void
    {
        $this->assertSame('<a>x</a>', (string) TAG::a('', 'x', title: false));
        $this->assertSame('<script>run()</script>', (string) TAG::script('', code: 'run()'));
        $this->assertSame('<meta charset="utf-8" />', (string) TAG::meta(charset: 'utf-8'));
        $this->assertSame('<param name="movie" />', (string) TAG::param('movie'));
    }

    /**
     * Every "Boolean attribute" of the HTML Living Standard.
     *
     * @see https://html.spec.whatwg.org/multipage/indices.html#attributes-3
     *
     * @return iterable<string, array{string}>
     */
    public static function booleanAttributeProvider(): iterable
    {
        $names = 'allowfullscreen alpha async autofocus autoplay checked controls customelementregistry default '
            . 'defer disabled formnovalidate headingreset inert ismap itemscope loop multiple muted nomodule '
            . 'novalidate open playsinline readonly required reversed selected shadowrootclonable '
            . 'shadowrootcustomelementregistry shadowrootdelegatesfocus shadowrootserializable switch';

        foreach (explode(' ', $names) as $name) {
            yield $name => [$name];
        }
    }

    #[DataProvider('booleanAttributeProvider')]
    public function testBooleanAttributesAreRenderedWithoutAValue(string $name): void
    {
        $this->assertSame("<div {$name}></div>", (string) TAG::div()->setAttribute($name, true));
    }

    public function testAnyTruthyValueTurnsABooleanAttributeOn(): void
    {
        $this->assertSame('<script defer></script>', (string) TAG::script(defer: 'defer'));
        $this->assertSame('<script async></script>', (string) TAG::script(async: 1));
        $this->assertSame('<input type="text" disabled />', (string) TAG::input()->setAttribute('disabled', 'disabled'));
    }

    public function testFalsyValuesTurnABooleanAttributeOff(): void
    {
        foreach ([false, null, 0, '0', ''] as $value) {
            $input = TAG::input()->setAttribute('disabled', true)->setAttribute('disabled', $value);

            $this->assertSame('<input type="text" />', (string) $input, var_export($value, true));
        }
    }

    public function testHiddenIsEnumeratedRatherThanBoolean(): void
    {
        $this->assertSame('<div hidden></div>', (string) TAG::div(hidden: true));
        $this->assertSame('<div hidden="until-found"></div>', (string) TAG::div(hidden: 'until-found'));
        $this->assertSame('<div hidden></div>', (string) TAG::div(hidden: 'until-found')->setAttribute('hidden', true));
        $this->assertSame('<div></div>', (string) TAG::div(hidden: true)->setAttribute('hidden', false));
        $this->assertSame('<div></div>', (string) TAG::div(hidden: 0));
        $this->assertSame('<div></div>', (string) TAG::div(hidden: '0'));
    }

    public function testStyleAttributeAndSetStyleAreRenderedAsOneAttribute(): void
    {
        $this->assertSame(
            '<div style="color: red;color: blue;" title="t"></div>',
            (string) TAG::div(style: 'color: red', title: 't')->setStyle('color', 'blue')
        );
        $this->assertSame(
            '<div style="color: red;margin: 0;"></div>',
            (string) TAG::div(style: 'color: red; ')->setStyle('margin', '0')
        );
    }

    public function testStyleAttributeAloneIsKeptAsWritten(): void
    {
        $this->assertSame('<div style="color: red; margin:0 "></div>', (string) TAG::div(style: 'color: red; margin:0 '));
    }

    public function testSettingTheStyleAttributeReplacesEarlierDeclarations(): void
    {
        $div = TAG::div()->setStyle('color', 'blue')->setAttribute('style', 'color: red');

        $this->assertSame('<div style="color: red"></div>', (string) $div);
    }

    public function testDataAndAriaAttributesAreNeverRenderedTwice(): void
    {
        $this->assertSame('<div data-x="2"></div>', (string) TAG::div()->setAttribute('data-x', '1')->data('x', '2'));
        $this->assertSame('<div data-x="2"></div>', (string) TAG::div()->data('x', '1')->setAttribute('data-x', '2'));
        $this->assertSame('<div aria-label="2"></div>', (string) TAG::div()->setAttribute('aria-label', '1')->aria('label', '2'));
        $this->assertSame('<div aria-label="2"></div>', (string) TAG::div()->aria('label', '1')->setAttribute('aria-label', '2'));
    }

    public function testTagsCanBeAddedAroundATagWithoutParent(): void
    {
        $div = TAG::div()->appendBefore(TAG::hr())->appendAfter(TAG::br());

        $this->assertSame('<hr /><div></div><br />', (string) $div);
    }

    public function testParentCanBeUnset(): void
    {
        $span = TAG::span();
        TAG::div()->append($span);

        $span->setParent(null);

        $this->assertNull($span->getParent());
    }

    public function testContentAroundATagSharesItsCurrentParent(): void
    {
        $before = TAG::hr();
        $after = TAG::br();
        $host = TAG::div();
        $host->appendBefore($before);

        $section = TAG::section()->append($host);
        $host->appendAfter($after);

        $this->assertSame($section, $before->getParent());
        $this->assertSame($section, $after->getParent());

        $main = TAG::main()->append($host);

        $this->assertSame($main, $before->getParent());
        $this->assertSame($main, $after->getParent());
    }

    public function testContentAroundAVoidTagIsAllowed(): void
    {
        $this->assertSame('a<br />b', (string) TAG::br()->appendBefore('a')->appendAfter('b'));
    }

    public function testCloneCopiesTheWholeContent(): void
    {
        $original = TAG::div()->append(TAG::ul()->append(TAG::li(html: 'a')))
            ->appendBefore(TAG::hr())
            ->appendAfter(TAG::br());

        $copy = clone $original;
        $copy->getAppendList()[0]->getAppendList()[0]->addClass('changed');
        $copy->getAppendBeforeList()[0]->addClass('x');
        $copy->getAppendAfterList()[0]->addClass('y');

        $this->assertSame('<hr /><div><ul><li>a</li></ul></div><br />', (string) $original);
        $this->assertSame('<hr class="x" /><div><ul><li class="changed">a</li></ul></div><br class="y" />', (string) $copy);
    }

    public function testClonedContentBelongsToTheClone(): void
    {
        $original = TAG::div()->append(TAG::span());
        TAG::section()->append($original);

        $copy = clone $original;

        $this->assertNull($copy->getParent());
        $this->assertSame($copy, $copy->getAppendList()[0]->getParent());
        $this->assertSame($original, $original->getAppendList()[0]->getParent());
    }

    public function testReplacedContentForgetsItsParent(): void
    {
        $old = TAG::p();
        $div = TAG::div()->append($old);

        $div->append('new', true);
        $this->assertNull($old->getParent());

        $div->append($old);
        $div->clearAppend();
        $this->assertNull($old->getParent());
    }

    public function testContentReplacedByItselfKeepsItsParent(): void
    {
        $p = TAG::p();
        $div = TAG::div()->append($p)->append($p, true);

        $this->assertSame($div, $p->getParent());
        $this->assertSame([$p], $div->getAppendList());
    }
}
