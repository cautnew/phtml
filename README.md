# PHTML

Build HTML with PHP objects instead of string concatenation. Create a tag, change its attributes and content as many times as you want, and render it only when you need it. Already have the HTML? The [HTML parser](#html-parser) turns it into those same objects.

It's possible to write HTML as a string, _but why?_

## Features

- One class per HTML tag in `CN\PHTML\Core` (`DIV`, `P`, `IMG`, `TABLE`, `FORM`, `DIALOG`, ...), plus static factories on `TAG` (`TAG::div()`, `TAG::img()`, ...).
- Fluent API: classes, `id`, `data-*`, `aria-*`, boolean attributes, inline styles and nested content.
- Void tags (`br`, `hr`, `img`, `input`, `meta`, `link`, `source`, ...) extend `NONCONTENTTAG`: they render self-closed and throw if you try to add content.
- Content can be a string, another tag or an `ArrayTAG` list.
- [HTML parser](#html-parser): `HTMLParser` turns existing HTML back into objects, which can be searched with CSS selectors and changed like the DOM.
- Optional Bootstrap (`BS`), Font Awesome (`FA`) and Tailwind (`TW`) helpers.

## Installation

Requires PHP 8.4 or newer with the `dom` extension.

```bash
composer require cautnew/phtml
```

```php
use CN\PHTML\Core\TAG;
```

## Usage

### Creating a tag

Use the static factories (no extra imports) or instantiate the class directly:

```php
use CN\PHTML\Core\DIV;
use CN\PHTML\Core\TAG;

$a = TAG::div('card', 'card-1', 'Hello');   // class, id, html
$b = new DIV(class: 'card', id: 'card-1', html: 'Hello');

echo $a; // <div class="card" id="card-1">Hello</div>
```

### Classes, attributes and styles

```php
$div = TAG::div();

$div->addClass('main-content')              // also accepts 'a b' or ['a', 'b']
    ->setAttribute('title', 'Div title')
    ->setAttribute('lang', 'en')
    ->data('role', 'panel')                 // data-role="panel"
    ->aria('label', 'Main panel')           // aria-label="Main panel"
    ->setStyle('color', 'green')            // style="color: green;"
    ->append('This is my div!');

echo $div;
```

Extra attributes can also be passed to any constructor or factory as named arguments:

```php
echo TAG::a('/home', 'Home', title: 'Go home');
```

### Nesting tags

```php
$div1 = new DIV(class: 'div-main', id: 'div-1');
$div2 = new DIV(class: 'div-child', id: 'div-2');

$div1->append($div2);       // $div2 can still be edited after being appended
$div2->append('Inside!');

echo $div1;
// <div class="div-main" id="div-1"><div class="div-child" id="div-2">Inside!</div></div>
```

Group several elements with `ArrayTAG`:

```php
use CN\PHTML\ArrayTAG;

$div = TAG::div('div-main');
$div->append(new ArrayTAG([
    TAG::p(html: 'My first paragraph'),
    TAG::p(html: 'My second paragraph'),
]));

echo $div;
```

### Content before and after a tag

```php
echo TAG::div(html: 'x')->appendBefore('<!-- start -->')->appendAfter('<!-- end -->');
// <!-- start --><div>x</div><!-- end -->
```

### Void tags

```php
echo TAG::br();                               // <br />
echo TAG::img('/logo.png', 'Company logo');   // <img src="/logo.png" alt="Company logo" />
echo TAG::hr('divider');                      // <hr class="divider" />

TAG::br()->append('text');                    // throws ContentNotAllowedException
```

### Forms

```php
use CN\PHTML\Core\INPUT_TEXT;

$form = TAG::form(action: '/save', method: 'post');
$form->append(TAG::label(for: 'name', html: 'Name'));
$form->append((new INPUT_TEXT(id: 'name', name: 'name', placeholder: 'Your name'))->required());
$form->append(
    TAG::select(name: 'country')
        ->append(TAG::option('br', 'Brazil')->selected())
        ->append(TAG::option('us', 'United States'))
);
$form->append(TAG::button(html: 'Save', type: 'submit'));

echo $form;
```

### Bootstrap 6 Alpha components

The `CN\PHTML\BS` namespace provides composable wrappers for Bootstrap 6 Alpha 1 components, grid/layout, tables, and form controls. Compose child objects with `append()` or pass them to a parent constructor. These objects generate markup and data attributes; Bootstrap CSS and its JavaScript modules are still required for styling and interactive plugins.

```php
use CN\PHTML\BS\BS;

$accordion = BS::accordion()->append(
    BS::accordionItem(open: true)
        ->append(BS::accordionHeader(html: 'Question'))
        ->append(BS::accordionBody(html: 'Answer'))
);

$button = BS::bsButton(html: 'Save')
    ->variant('solid')
    ->theme('success')
    ->disabled();

$dialog = BS::bsDialog(id: 'help')->append(
    BS::dialogBody(html: 'Native HTML dialog')
);

echo $accordion, $button, $dialog;
```

Component wrappers include variant and state helpers such as `theme()`, `active()`, `disabled()`, `open()`, `show()`, and `size()`. Bootstrap 6-specific markup is used for native `<details>/<summary>` accordions, `<dialog>`/drawers, theme variants, and responsive grid classes. For other utility classes or data/ARIA attributes, use `addClass()`, `data()`, and `aria()` as with core tags.

The `BS` class extends the core `TAG` class, so factories that share a name with HTML tags use a `bs` prefix: `BS::bsButton()`, `BS::bsDialog()`, `BS::bsMenu()`, `BS::bsNav()`, `BS::bsProgress()`, and `BS::bsTable()`.

### Tables

```php
$table = TAG::table('table')
    ->append(TAG::caption(side: 'bottom', html: 'Users'))
    ->append(TAG::thead()->append(TAG::tr()->append(TAG::th(html: 'Name'))))
    ->append(TAG::tbody()->append(TAG::tr()->append(TAG::td(html: 'Ann'))));

echo $table;
```

### Text-level and semantic tags

```php
echo TAG::p(html: 'Press ' . TAG::kbd(html: 'Ctrl+C') . ' to copy.');
echo TAG::time('2024-05-01', html: 'May 1st');
echo TAG::figure()->append(TAG::img('/a.png', 'A'))->append(TAG::figcaption(html: 'Figure A'));
echo TAG::details()->append(TAG::summary(html: 'More'))->append('Hidden text');
```

### A complete page

```php
use CN\PHTML\Templates\HTML5;

$page = new HTML5();
$page->setPageTitle('My page');
$page->appendToBody(TAG::h1(html: 'Welcome'));

echo $page;
```

## HTML parser

`HTMLParser` converts an HTML string into PHTML objects, so you can read and change existing HTML (ready-to-run scripts are listed in [Running the examples](#running-the-examples)):

```php
use CN\PHTML\Core\TAG;
use CN\PHTML\HTMLParser;

$page = (new HTMLParser())->parse('<ul class="menu"><li><a href="/">Home</a></li></ul>');

$page->findOne('a')->setAttribute('href', '/start?from=menu&lang=en')->setText('Start');
$page->findOne('ul.menu')->append(TAG::li()->append(TAG::a('/about', 'About')));

echo $page;
// <ul class="menu"><li><a href="/start?from=menu&amp;lang=en">Start</a></li><li><a href="/about">About</a></li></ul>
```

`parse()` accepts a fragment or a complete document (starting with `<!DOCTYPE` or `<html>`) encoded in UTF-8, and returns a `FRAGMENT`: a list of nodes without a tag of its own. Each element becomes an object of its class (`DIV`, `INPUT`...); unknown, SVG and MathML elements become a plain `TAG`. Text, comments and the doctype become strings.

To use your own classes, give them to the factory (their constructors are not called):

```php
use CN\PHTML\Core\TAG;
use CN\PHTML\HTMLParser;
use CN\PHTML\Parser\ElementFactory;

class UserCard extends TAG {}

$parser = new HTMLParser(new ElementFactory(['user-card' => UserCard::class]));
```

### Navigating

These work on parsed tags and on tags built by hand:

| Method | Description |
|--------|-------------|
| `find($selector)` / `findOne($selector)` | Descendant tags matching a CSS selector. |
| `children()` / `childNodes()` | Child tags, or child tags and strings. |
| `getParent()` | The tag that holds this one. |
| `text()` | The text of the content, without markup. |
| `getAttribute($name)` / `getAttributes()` / `hasAttribute($name)` | Read attributes. |
| `hasClass($class)` | Whether the tag has a CSS class. |

### Changing

| Method | Description |
|--------|-------------|
| `setText($text)` | Replaces the content with plain text, escaping it. |
| `prepend(...$content)` | Inserts content before the first child. |
| `before(...$content)` / `after(...$content)` | Inserts content next to the tag, inside its parent. |
| `replaceWith(...$content)` / `remove()` | Replaces or removes the tag. |
| `removeAttribute($name)` / `removeClass($class)` | Remove attributes and classes. |

As in the DOM, `prepend()`, `before()`, `after()` and `replaceWith()` move the tags they are given. Two things differ:

- `append()` leaves the tag where it was too. To move it, use `$list->append($item->remove())`.
- Strings are HTML, not text: use `setText()`, or `CN\PHTML\Escaper::text()`, for user input.

To wrap a tag, put the wrapper in its place first: `$p->replaceWith($div); $div->append($p);`.

### Missing results and errors

- `findOne()` returns `null` when nothing matches, and so does `getAttribute()` for a missing attribute.
- An invalid CSS selector throws `InvalidSelectorException`.
- `before()`, `after()` and `replaceWith()` throw a `LogicException` on a tag that is not inside another one.
- Moving a tag into itself, or into or next to one of its own descendants, throws a `LogicException`.

### What to expect

- The HTML is read as a browser reads it (HTML5), so the output is equivalent to the source but not identical: missing tags such as `<tbody>` are added, names are lowercased, attributes are reordered and entities are rewritten.
- Attribute values of parsed tags are plain text (`&`, not `&amp;`) and are escaped when rendered.
- The parser is **not a sanitizer**: scripts and event attributes are kept.
- `find()` searches tag objects only, not the HTML inside strings. A selector cannot refer to ancestors of the tag you call it on, `:scope` is not supported and, unlike in the DOM, the content of `<template>` is searched.
- Limit the size of untrusted input: extremely deep nesting exhausts the PHP stack.

## List tags (tags built from a list of children)

For every tag that has required children in the HTML content model there is a `*_LIST` class in `CN\PHTML\Lists`. It works like the plain tag, but its first argument is a list (array or `ArrayTAG`) of children. Only the allowed child types are accepted; anything else throws an `InvalidArgumentException`. Every other argument is forwarded to the plain tag (`class`, `id`, `html`, extra attributes...).

```php
use CN\PHTML\Core\{TAG, TD, TH};
use CN\PHTML\Lists\{TABLE_LIST, TBODY_LIST, THEAD_LIST, TR_LIST, UL_LIST};

echo new UL_LIST([TAG::li(html: 'First'), TAG::li(html: 'Second')], class: 'menu');
// <ul class="menu"><li>First</li><li>Second</li></ul>

echo TAG::selectList([TAG::option('br', 'Brazil'), TAG::option('us', 'USA')], name: 'country');

echo new TABLE_LIST([
    new THEAD_LIST([new TR_LIST([new TH(html: 'Name')])]),
    new TBODY_LIST([new TR_LIST([new TD(html: 'Ann')])]),
], class: 'table');

new UL_LIST([TAG::p(html: 'x')]); // InvalidArgumentException: only LI is accepted
```

More helpers: `addItem($child)` and `setItems($list)` add children later; `UL_LIST::allowedChildren()` returns the accepted classes; `TR_LIST::newList([...])` builds an `ArrayTAG` that validates its own items. Each class also has a factory on `TAG` (`TAG::ulList()`, `TAG::trList()`...). A runnable demo is in [src/Examples/ListExamples.php](src/Examples/ListExamples.php).

| Class | Accepted children |
|-------|-------------------|
| `UL_LIST`, `OL_LIST`, `MENU_LIST` | `LI` |
| `SELECT_LIST` | `OPTION`, `OPTGROUP` |
| `OPTGROUP_LIST`, `DATALIST_LIST` | `OPTION` |
| `TABLE_LIST` | `CAPTION`, `COLGROUP`, `THEAD`, `TBODY`, `TFOOT`, `TR` |
| `THEAD_LIST`, `TBODY_LIST`, `TFOOT_LIST` | `TR` |
| `TR_LIST` | `TH`, `TD` |
| `COLGROUP_LIST` | `COL` |
| `DL_LIST` | `DT`, `DD` |
| `HEAD_LIST` | `TITLE`, `META`, `LINK`, `BASE`, `SCRIPT`, `STYLE`, `NOSCRIPT`, `TEMPLATE` |
| `HTML_LIST` | `HEAD`, `BODY` |
| `PICTURE_LIST` | `SOURCE`, `IMG` |
| `AUDIO_LIST`, `VIDEO_LIST` | `SOURCE`, `TRACK` |
| `MAP_LIST` | `AREA` |
| `RUBY_LIST` | `RT`, `RP` |
| `HGROUP_LIST` | `H1`–`H6`, `P` |
| `TAG_OBJECT_LIST` | `PARAM` |

## Supported tags

| Group | Classes (`CN\PHTML\Core`) |
|-------|---------------------------|
| Document | `HTML`, `HEAD`, `BODY`, `TITLE`, `META`, `LINK`, `BASE`, `SCRIPT`, `STYLE`, `NOSCRIPT`, `TEMPLATE`, `SLOT` |
| Sections | `HEADER`, `NAV`, `MAIN`, `SECTION`, `ARTICLE`, `ASIDE`, `FOOTER`, `ADDRESS`, `HGROUP`, `SEARCH`, `H1`–`H6` |
| Grouping | `DIV`, `P`, `PRE`, `BLOCKQUOTE`, `HR`, `UL`, `OL`, `LI`, `MENU`, `DL`, `DT`, `DD`, `FIGURE`, `FIGCAPTION` |
| Text | `A`, `ABBR`, `B`, `BDI`, `BDO`, `BR`, `CITE`, `CODE`, `DATA`, `DFN`, `EM`, `I`, `KBD`, `MARK`, `Q`, `RP`, `RT`, `RUBY`, `S`, `SAMP`, `SMALL`, `SPAN`, `STRONG`, `SUB`, `SUP`, `TIME`, `U`, `VARIABLE` (`<var>`), `WBR`, `DEL`, `INS` |
| Embedded | `IMG`, `PICTURE`, `SOURCE`, `TRACK`, `AUDIO`, `VIDEO`, `CANVAS`, `IFRAME`, `EMBED`, `TAG_OBJECT` (`<object>`), `PARAM`, `MAP`, `AREA` |
| Tables | `TABLE`, `CAPTION`, `COLGROUP`, `COL`, `THEAD`, `TBODY`, `TFOOT`, `TR`, `TH`, `TD` |
| Forms | `FORM`, `FIELDSET`, `LEGEND`, `LABEL`, `INPUT`, `INPUT_TEXT`, `INPUT_HIDDEN`, `INPUT_SUBMIT`, `BUTTON`, `SELECT`, `OPTGROUP`, `OPTION`, `DATALIST`, `TEXTAREA`, `OUTPUT`, `PROGRESS`, `METER` |
| Interactive | `DETAILS`, `SUMMARY`, `DIALOG` |

Every class has a static factory on `TAG` named after the tag (`TAG::pre()`, `TAG::dialog()`...). Names that would clash with existing methods are prefixed: `TAG::tagTitle()`, `TAG::tagData()`, `TAG::tagCol()`, `TAG::tagObject()`; and `<var>` is `TAG::variable()`.

> Tags built by hand write attribute values as given: they are **not** escaped, so escape user input with `htmlspecialchars()` before passing it to them. Tags created by `HTMLParser` escape their attribute values themselves. Content strings are always written as HTML.

## Methods

| Method | Description |
|--------|-------------|
| `setAttribute($name, $value)` / `attribute()` | Sets an attribute. Boolean attributes (`required`, `disabled`, `checked`, `defer`...) take `true`/`false`; `hidden` also takes `'until-found'`. Empty values are ignored, except for `alt` and `value`. |
| `addClass($class)` | Adds one or more CSS classes. |
| `setId($id)` / `id()` and `setName($name)` / `name()` | Set `id` and `name`. |
| `setStyle($property, $value)` | Sets an inline CSS property from an allowed list. |
| `data($name, $value)` / `aria($name, $value)` | Set `data-*` and `aria-*` attributes. |
| `append($content)` | Adds a string, tag or `ArrayTAG` inside the tag. |
| `appendBefore($content)` / `appendAfter($content)` | Adds content outside the tag. |
| `clearAppend()` | Removes the inner content. |
| `render()` / `echo $tag` | Returns the HTML string. |

## Running the examples

The scripts in `src/Examples` print their result to the terminal. Clone the repository, install the dependencies and run any of them with PHP:

```bash
composer install
php src/Examples/Html/01_ParseAndRender.php
```

To run every HTML example, one after the other:

```bash
for example in src/Examples/Html/[0-9]*.php; do
    echo "== $example"
    php "$example"
done
```

| Script in `src/Examples/Html` | What it shows |
|-------------------------------|---------------|
| `01_ParseAndRender.php` | Parsing a fragment and a complete document, and rendering them back. |
| `02_SelectElements.php` | `find()` and `findOne()` with CSS selectors, including no match and an invalid selector. |
| `03_WalkTheTree.php` | `children()`, `childNodes()`, `text()` and `getParent()`. |
| `04_ExtractData.php` | Reading the rows of a table into a PHP array. |
| `05_ChangeAttributes.php` | Attributes, classes, `data-*`, `aria-*`, styles and boolean attributes. |
| `06_ChangeTextAndContent.php` | `setText()`, `prepend()`, `append()` and escaping user input. |
| `07_MoveAndRemove.php` | Moving, inserting, wrapping and removing elements. |
| `08_FillAForm.php` | Filling inputs, a checkbox, a select and a textarea. |
| `09_RepeatATemplate.php` | Building a list by cloning the content of a `<template>`. |
| `10_CustomElements.php` | A custom element with its own class (`ProductCard.php`) and methods. |

`src/Examples/ListExamples.php` (list tags) and `src/Examples/TestHTML5.php` (page template) run the same way.

## Tests

```bash
composer install
composer test
```

## License

MIT
