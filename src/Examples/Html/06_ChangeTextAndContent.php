<?php

declare(strict_types=1);

/**
 * Change what is inside the tags, keeping user input safe.
 */

use CN\PHTML\Core\TAG;
use CN\PHTML\Escaper;
use CN\PHTML\HTMLParser;

require __DIR__ . '/../../../vendor/autoload.php';

$parser = new HTMLParser();
$page = $parser->parse('<div id="comment"><p class="author">?</p><p class="body">?</p></div>');

// Pretend these came from a user.
$author = 'Ann <ann@example.com>';
$message = '<script>alert("hi")</script> & welcome';

// setText() takes the value as text: nothing in it becomes markup.
$page->findOne('.author')->setText($author);
$page->findOne('.body')->setText($message);

$comment = $page->findOne('#comment');

// prepend() and append() accept tags...
$comment->prepend(TAG::h2(html: 'Comment'));

// ...and strings, which are written as HTML: escape user input that goes into them.
$comment->append('<small>Posted by ' . Escaper::text($author) . '</small>');

// find() does not look inside strings. Parse the HTML first to keep it searchable.
$comment->append($parser->parse('<footer><a href="/reply">Reply</a></footer>'));
$comment->findOne('footer a')->addClass('button');

echo '<small> tags found: ', count($comment->find('small')), PHP_EOL;
echo $page, PHP_EOL;
