<?php

namespace CN\PHTML\Tests;

use CN\PHTML\ArrayTAG;
use CN\PHTML\Core\FRAGMENT;
use CN\PHTML\Core\TAG;
use CN\PHTML\Exceptions\ContentNotAllowedException;
use CN\PHTML\Exceptions\InvalidSelectorException;
use CN\PHTML\HTMLParser;
use InvalidArgumentException;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TreeNavigationTest extends TestCase
{
    private function parse(string $html): FRAGMENT
    {
        return (new HTMLParser())->parse($html);
    }

    /** The first tag of the parsed HTML. */
    private function first(string $html): TAG
    {
        return $this->parse($html)->children()[0];
    }

    /**
     * @param list<TAG> $tags
     * @return list<string>
     */
    private function texts(array $tags): array
    {
        return array_map(fn (TAG $tag) => $tag->text(), $tags);
    }

    public function testChildNodesAreListedInRenderingOrder(): void
    {
        $li = TAG::li();
        $ul = TAG::ul()->append('a')->append($li);
        $hr = TAG::hr();
        $li->appendBefore($hr)->appendAfter('z');

        $this->assertSame(['a', $hr, $li, 'z'], $ul->childNodes());
        $this->assertSame([$hr, $li], $ul->children());
        $this->assertSame($ul, $hr->getParent());
    }

    public function testFindByCssSelector(): void
    {
        $page = $this->parse('<div id="a" class="card"><ul><li class="on">1</li><li>2</li></ul></div><p>3</p>');

        $this->assertSame(['1', '2'], $this->texts($page->find('li')));
        $this->assertSame('1', $page->findOne('#a .on')->text());
        $this->assertSame('3', $page->findOne('div + p')->text());
        $this->assertSame('2', $page->findOne('li:last-child')->text());
        $this->assertSame(['1', '2', '3'], $this->texts($page->find('li, p')));
        $this->assertNull($page->findOne('table'));
        $this->assertSame([], $page->find('table'));
        $this->assertSame($page->getAppendList()[0], $page->findOne('div'));
    }

    public function testFindSearchesTheDescendantsOfATag(): void
    {
        $div = $this->first('<div class="x"><div class="x">in</div></div>');

        $this->assertSame(['in'], $this->texts($div->find('.x')));
        // The tag itself counts as an ancestor, as in querySelectorAll().
        $this->assertSame(['in'], $this->texts($div->find('div.x > div')));
    }

    public function testFindOnHandBuiltTags(): void
    {
        $link = TAG::a('/x?a=1&amp;b=2', 'go');
        $input = TAG::input()->setAttribute('required', true)->data('role', 'main');
        $form = TAG::form()->append($link)->append($input)->append('<b>raw strings are not searched</b>');

        $this->assertSame($link, $form->findOne('a[href="/x?a=1&b=2"]'));
        $this->assertSame($input, $form->findOne('input[required][data-role=main]'));
        $this->assertNull($form->findOne('b'));
    }

    public function testFindWithUnusualNames(): void
    {
        $page = $this->parse(
            '<button @click="go()" #ref [x]="1" :class="c">k</button><a<b></a<b>'
            . '<svg viewBox="0 0 1 1"><foreignObject></foreignObject></svg>'
        );

        $this->assertSame(['k'], $this->texts($page->find('[\@click="go()"]')));
        $this->assertCount(1, $page->find('button[\#ref][\[x\]][\:class]'));
        $this->assertCount(1, $page->find('svg[viewBox] foreignObject'));
        $this->assertCount(4, $page->find('*'));
    }

    public function testATagShownTwiceIsFoundOnce(): void
    {
        $item = TAG::li(html: 'x');

        $this->assertSame([$item], TAG::ul()->append($item)->append($item)->find('li'));
    }

    public function testInvalidSelectorsAreReported(): void
    {
        $this->expectException(InvalidSelectorException::class);

        TAG::div()->find('div[');
    }

    public function testReadingAttributes(): void
    {
        $tag = $this->first(
            '<a hidden id="i" class="b c" href="/?x=1&amp;y=2" data-k="v" aria-label="l" style="color: red" download>t</a>'
        );

        $this->assertSame([
            'class' => 'b c',
            'id' => 'i',
            'href' => '/?x=1&y=2',
            'style' => 'color: red',
            'download' => '',
            'data-k' => 'v',
            'aria-label' => 'l',
            'hidden' => '',
        ], $tag->getAttributes());
        $this->assertSame('/?x=1&y=2', $tag->getAttribute('href'));
        $this->assertSame('', $tag->getAttribute('hidden'));
        $this->assertTrue($tag->hasAttribute('hidden'));
        $this->assertNull($tag->getAttribute('title'));
        $this->assertFalse($tag->hasAttribute('title'));
    }

    public function testAttributesSetByHand(): void
    {
        $div = TAG::div()->setStyle('color', 'red')->setAttribute('title', '&amp;')->setAttribute('inert', false);

        $this->assertSame(['title' => '&amp;', 'style' => 'color: red;'], $div->getAttributes());
        $this->assertFalse($div->hasAttribute('inert'));
        $this->assertNull($div->getAttribute('inert'));
    }

    public function testListValuesAreJoined(): void
    {
        $div = TAG::div()->setDataAttribute('ids', ['1', '2']);

        $this->assertSame('1 2', $div->getAttribute('data-ids'));
        $this->assertSame('<div data-ids="1 2"></div>', (string) $div);
    }

    public function testRemovingAttributes(): void
    {
        $tag = $this->first('<div id="i" name="n" class="c" style="a:b" data-x="1" aria-y="2" title="t" hidden>d</div>');
        $tag->setStyle('color', 'red');

        foreach (['id', 'name', 'class', 'style', 'data-x', 'aria-y', 'title', 'hidden', 'missing'] as $name) {
            $tag->removeAttribute($name);
        }

        $this->assertSame('<div>d</div>', (string) $tag);
    }

    public function testClasses(): void
    {
        $p = TAG::p()->addClass('a b c d');

        $this->assertTrue($p->hasClass('b'));
        $this->assertFalse($p->hasClass('e'));
        $this->assertSame(['b', 'd'], $p->removeClass('a c')->getClassList());
        $this->assertSame('<p></p>', (string) $p->removeClass(['b', 'd']));
    }

    public function testText(): void
    {
        $div = $this->first('<div>Olá <b>&lt;mundo&gt;</b><!-- c --> &amp;&nbsp;fim</div>');

        $this->assertSame("Olá <mundo> &\u{A0}fim", $div->text());
        $this->assertSame('a < b && c', $this->first('<script>a < b && c</script>')->text());
        $this->assertSame('bold & x', TAG::div()->append('<b>bold</b> &amp; x<!-- c -->')->text());
        $this->assertSame('a', $this->parse('<!DOCTYPE html><title>a</title>')->text());
    }

    public function testSetTextReplacesTheContentWithPlainText(): void
    {
        $div = $this->first('<div><p>old</p></div>');
        $old = $div->children()[0];

        $div->setText('<script> & "q"');

        $this->assertSame('<div>&lt;script&gt; &amp; "q"</div>', (string) $div);
        $this->assertSame('<script> & "q"', $div->text());
        $this->assertNull($old->getParent());
        $this->assertSame('<div></div>', (string) $div->setText(''));
    }

    public function testSetTextOfRawTextElements(): void
    {
        $script = $this->first('<script></script>')->setText('a < b && c');

        $this->assertSame('<script>a < b && c</script>', (string) $script);
    }

    public function testSetTextCannotCloseARawTextElement(): void
    {
        $this->expectException(InvalidArgumentException::class);

        TAG::script()->setText('x = "</SCRIPT><script>alert(1)"');
    }

    public function testPrepend(): void
    {
        $ul = $this->first('<ul><li>c</li></ul>');

        $ul->prepend(TAG::li(html: 'a'), TAG::li(html: 'b'));

        $this->assertSame('<ul><li>a</li><li>b</li><li>c</li></ul>', (string) $ul);
        $this->assertSame($ul, $ul->children()[0]->getParent());
    }

    public function testBeforeAndAfter(): void
    {
        $page = $this->parse('<ul><li>b</li></ul>');
        $b = $page->findOne('li');
        $a = TAG::li(html: 'a');

        $b->before($a)->after($this->parse('<li>c</li>'), new ArrayTAG([TAG::li(html: 'd')]), '<!--e-->');

        $this->assertSame('<ul><li>a</li><li>b</li><li>c</li><li>d</li><!--e--></ul>', (string) $page);
        $this->assertSame($b->getParent(), $a->getParent());
    }

    public function testInsertingMovesTags(): void
    {
        $page = $this->parse('<ul><li>1</li><li>2</li><li>3</li></ul><ol></ol>');
        [$one, $two, $three] = $page->find('li');

        $one->before($three);
        $this->assertSame('<ul><li>3</li><li>1</li><li>2</li></ul><ol></ol>', (string) $page);

        $page->findOne('ol')->prepend($one, $two);
        $this->assertSame('<ul><li>3</li></ul><ol><li>1</li><li>2</li></ol>', (string) $page);
    }

    public function testATagCanBePlacedRelativeToItself(): void
    {
        $page = $this->parse('<ul><li>1</li><li>2</li></ul>');
        [, $two] = $page->find('li');

        $two->before($two)->after($two)->replaceWith($two);
        $this->assertSame('<ul><li>1</li><li>2</li></ul>', (string) $page);

        $two->replaceWith('<!--a-->', $two, '<!--b-->');
        $this->assertSame('<ul><li>1</li><!--a--><li>2</li><!--b--></ul>', (string) $page);
        $this->assertSame($page->findOne('ul'), $two->getParent());
    }

    public function testTheGivenOrderWinsWhenATagIsAmongItsOwnSiblings(): void
    {
        $page = $this->parse('<ul><li>1</li><li>2</li></ul>');
        [$one, $two] = $page->find('li');

        $two->before($two, $one);
        $this->assertSame('<ul><li>2</li><li>1</li></ul>', (string) $page);

        $two->after($one, $two);
        $this->assertSame('<ul><li>1</li><li>2</li></ul>', (string) $page);
    }

    public function testInsertingAFragmentEmptiesIt(): void
    {
        $fragment = $this->parse('<li>a</li>b');
        $ul = TAG::ul()->prepend($fragment);

        $this->assertSame('<ul><li>a</li>b</ul>', (string) $ul);
        $this->assertSame('', (string) $fragment);
        $this->assertSame($ul, $ul->children()[0]->getParent());
    }

    public function testReplaceWith(): void
    {
        $page = $this->parse('<div><p>old</p></div>');
        $p = $page->findOne('p');

        $p->replaceWith(TAG::span(html: 'new'), ' tail');

        $this->assertSame('<div><span>new</span> tail</div>', (string) $page);
        $this->assertNull($p->getParent());
    }

    public function testWrappingAndUnwrapping(): void
    {
        $page = $this->parse('<p>x</p>');
        $p = $page->findOne('p');
        $wrapper = TAG::div();

        $p->replaceWith($wrapper);
        $wrapper->append($p);
        $this->assertSame('<div><p>x</p></div>', (string) $page);

        $wrapper->replaceWith(...$wrapper->childNodes());
        $this->assertSame('<p>x</p>', (string) $page);
        $this->assertSame($page, $p->getParent());
    }

    public function testRemove(): void
    {
        $page = $this->parse('<ul><li>1</li><li>2</li></ul>');
        [$one] = $page->find('li');

        $this->assertSame($one, $one->remove());
        $this->assertNull($one->getParent());
        $this->assertSame('<ul><li>2</li></ul>', (string) $page);

        $page->findOne('ul')->append($one->remove());
        $this->assertSame('<ul><li>2</li><li>1</li></ul>', (string) $page);
    }

    public function testContentAroundATagBelongsToIt(): void
    {
        $p = TAG::p();
        $div = TAG::div()->append($p);
        $hr = TAG::hr();
        $br = TAG::br();
        $p->appendBefore($hr)->appendAfter('tail');

        $hr->remove();
        $this->assertSame('<div><p></p>tail</div>', (string) $div);

        $p->appendBefore($br);
        $br->before('a');
        $this->assertSame('<div>a<br /><p></p>tail</div>', (string) $div);

        $p->before('b');
        $this->assertSame('<div>ba<br /><p></p>tail</div>', (string) $div);

        $p->remove();
        $this->assertSame('<div>b</div>', (string) $div);
        $this->assertNull($br->getParent());
    }

    public function testContentAroundATagCanBeMovedOutOfIt(): void
    {
        $span = TAG::span(html: 's');
        $hr = TAG::hr();
        $br = TAG::br();
        $p = TAG::p();
        $div = TAG::div()->append($p);

        $p->appendBefore($span)->before($span);
        $this->assertSame('<div><span>s</span><p></p></div>', (string) $div);

        $p->appendBefore($hr)->after($hr);
        $this->assertSame('<div><span>s</span><p></p><hr /></div>', (string) $div);

        $p->appendAfter($br)->replaceWith($br);
        $this->assertSame('<div><span>s</span><br /><hr /></div>', (string) $div);
        $this->assertSame('<p></p>', (string) $p);
        $this->assertSame($div, $br->getParent());
    }

    public static function moveProvider(): iterable
    {
        yield 'before' => ['before'];
        yield 'after' => ['after'];
        yield 'replace with' => ['replaceWith'];
        yield 'prepend' => ['prepend'];
    }

    #[DataProvider('moveProvider')]
    public function testContentAroundATagCannotTakeThatTagAlong(string $method): void
    {
        $span = TAG::span();
        $around = TAG::b()->append($span);
        $p = TAG::p();
        $div = TAG::div()->append($p);
        $p->appendBefore($around);

        foreach ([$around, $span] as $tag) {
            try {
                $tag->$method($p);
                $this->fail('Expected a LogicException.');
            } catch (LogicException) {
                $this->assertSame('<div><b><span></span></b><p></p></div>', (string) $div);
            }
        }
    }

    public function testSiblingsCannotBeAddedWithoutAParent(): void
    {
        $this->expectException(LogicException::class);

        TAG::div()->before('x');
    }

    public static function cycleProvider(): iterable
    {
        yield 'prepend itself' => [fn (TAG $outer, TAG $inner) => $inner->prepend($inner)];
        yield 'prepend an ancestor' => [fn (TAG $outer, TAG $inner) => $inner->prepend($outer)];
        yield 'before an ancestor' => [fn (TAG $outer, TAG $inner) => $inner->before($outer)];
        yield 'replace with the parent' => [fn (TAG $outer, TAG $inner) => $inner->replaceWith($outer)];
        yield 'ancestor in a list' => [fn (TAG $outer, TAG $inner) => $inner->after('x', new ArrayTAG([$outer]))];
    }

    #[DataProvider('cycleProvider')]
    public function testATagCannotBeInsertedIntoItself(\Closure $insert): void
    {
        $page = $this->parse('<div><p>x</p></div>');

        try {
            $insert($page->findOne('div'), $page->findOne('p'));
            $this->fail('Expected a LogicException.');
        } catch (LogicException) {
            $this->assertSame('<div><p>x</p></div>', (string) $page);
        }
    }

    public function testVoidTagsHoldNothing(): void
    {
        $this->expectException(ContentNotAllowedException::class);

        TAG::br()->prepend('x');
    }

    public function testAFragmentHasNothingAroundIt(): void
    {
        $this->expectException(LogicException::class);

        (new FRAGMENT())->appendBefore('x');
    }

    public function testTopLevelNodesOfAFragmentCanBeChanged(): void
    {
        $page = $this->parse('<p>1</p><p>2</p>');
        [$one, $two] = $page->children();

        $one->remove();
        $two->before(TAG::hr());

        $this->assertSame('<hr /><p>2</p>', (string) $page);
        $this->assertSame($page, $two->getParent());
    }

    public function testClonedTreesAreIndependent(): void
    {
        $page = $this->parse('<ul><li>1</li></ul>');
        $copy = clone $page;

        $copy->findOne('li')->setText('2');

        $this->assertSame('<ul><li>1</li></ul>', (string) $page);
        $this->assertSame('<ul><li>2</li></ul>', (string) $copy);
        $this->assertSame($copy, $copy->children()[0]->getParent());
    }
}
