<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace booktool_importh5p;

use booktool_importh5p\local\marker;
use booktool_importh5p\local\scanner;

#[\PHPUnit\Framework\Attributes\CoversClass(\booktool_importh5p\local\scanner::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\booktool_importh5p\local\marker::class)]
/**
 * Tests for finding H5P places in a chapter.
 *
 * @package    booktool_importh5p
 * @copyright  2027 ETH Zurich
 * @author     Nexterday {@link https://github.com/nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \booktool_importh5p\local\scanner
 * @covers     \booktool_importh5p\local\marker
 */
final class scanner_test extends \basic_testcase {
    /**
     * Every way in which WordPress and Pressbooks show an H5P.
     *
     * @dataProvider places
     * @param string $html text of a chapter
     * @param array $expected id, short name, source and text that is replaced
     */
    public function test_find(string $html, array $expected): void {
        $found = array_map(
            fn(marker $m): array => [$m->id, $m->slug, $m->source, substr($html, $m->offset, $m->length), $m->block],
            scanner::find($html),
        );
        $this->assertSame($expected, $found);
    }

    /**
     * Data for test_find.
     *
     * @return array[]
     */
    public static function places(): array {
        $embed = '<iframe src="https://Books.example.org/bio/wp-admin/admin-ajax.php?action=h5p_embed&amp;id=42" width="900"'
            . ' height="300" title="Cells"></iframe>';
        $script = '<script src="https://books.example.org/wp-content/plugins/h5p/h5p-resizer.js" charset="UTF-8"></script>';
        $wrapper = '<div class="h5p-iframe-wrapper"><iframe id="h5p-iframe-42" class="h5p-iframe" data-content-id="42"'
            . ' style="height:1px" src="about:blank" frameBorder="0" scrolling="no" title="Cells"></iframe></div>';
        $notice = '<div class="textbox interactive-content"><span class="interactive-content__icon"></span>'
            . '<p>An interactive H5P element has been excluded from this version of the text. You can view it online here:'
            . '<a href="https://books.example.org/bio/?p=61#h5p-42" title="Cells">https://books.example.org/bio/?p=61#h5p-42</a>'
            . '</p></div>';
        return [
            'nothing' => ['<p>H5P is a tool.</p>', []],
            'shortcode in running text' => ['<p>Try [h5p id="42"] now</p>', [[42, '', '', '[h5p id="42"]', false]]],
            'paragraph of its own' => [
                'a<p class="x">&nbsp;[h5p id="42"]<br /></p>b',
                [[42, '', '', '<p class="x">&nbsp;[h5p id="42"]<br /></p>', true]],
            ],
            'paragraph that is the target of a link' => [
                '<p id="quiz">[h5p id="42"]</p>',
                [[42, '', '', '[h5p id="42"]', false]],
            ],
            'other quotation marks' => [
                "[h5p id='1'] [h5p id=2] [h5p id=&quot;3&quot;] [h5p id=\u{201C}4\u{201D}] [h5p id=&#8221;5&#8243;]",
                [
                    [1, '', '', "[h5p id='1']", false],
                    [2, '', '', '[h5p id=2]', false],
                    [3, '', '', '[h5p id=&quot;3&quot;]', false],
                    [4, '', '', "[h5p id=\u{201C}4\u{201D}]", false],
                    [5, '', '', '[h5p id=&#8221;5&#8243;]', false],
                ],
            ],
            'space that does not break, and closing tag' => [
                "[h5p\u{00A0}id=\"6\"][/h5p]",
                [[6, '', '', "[h5p\u{00A0}id=\"6\"][/h5p]", false]],
            ],
            'short name' => ['[h5p slug="parts-of-a-cell"]', [[0, 'parts-of-a-cell', '', '[h5p slug="parts-of-a-cell"]', false]]],
            'without a number' => ['[h5p title="x"]', [[0, '', '', '[h5p title="x"]', false]]],
            'text about the shortcode' => ['<p>Write [[h5p id="42"]] to show it.</p>', []],
            'another shortcode' => ['[h5pgallery id="42"]', []],
            'embed code with script' => ["<p>$embed$script</p>", [[42, '', 'books.example.org/bio', "<p>$embed$script</p>", true]]],
            'embed code without script' => ["x $embed y", [[42, '', 'books.example.org/bio', $embed, false]]],
            'video beside it' => ['<iframe src="https://video.example.org/h5p"></iframe>', []],
            'saved page, own frame' => [$wrapper, [[42, '', '', $wrapper, true]]],
            'saved page, no frame' => [
                '<div class="h5p-content" data-content-id="7"></div>',
                [[7, '', '', '<div class="h5p-content" data-content-id="7"></div>', true]],
            ],
            'notice of a Pressbooks export' => [
                "<p>a</p>$notice<p>b</p>",
                [[42, '', 'books.example.org/bio', $notice, true]],
            ],
            'several, in order' => [
                "$notice<p>[h5p id=\"1\"]</p>$wrapper",
                [
                    [42, '', 'books.example.org/bio', $notice, true],
                    [1, '', '', '<p>[h5p id="1"]</p>', true],
                    [42, '', '', $wrapper, true],
                ],
            ],
        ];
    }

    /**
     * Addresses that people type or copy lead to the same book.
     */
    public function test_source(): void {
        $same = [
            'https://books.example.org/bio/',
            'http://BOOKS.example.org/bio',
            'books.example.org/bio/',
            '//books.example.org/bio/?p=3#h5p-2',
            'https://books.example.org/bio/wp-admin/admin-ajax.php?action=h5p_embed&amp;id=4',
            'https://books.example.org/bio/chapter/cells/#h5p-4',
            'https://books.example.org/bio/front-matter/about-this-book#h5p-4',
        ];
        foreach ($same as $url) {
            $this->assertSame('books.example.org/bio', scanner::source($url));
        }
        $this->assertSame('books.example.org', scanner::source('https://books.example.org'));
        $this->assertSame('books.example.org/part', scanner::source('https://books.example.org/part/chapter/cells/'));
        $this->assertNotSame(scanner::source('https://a.example.org/x'), scanner::source('https://a.example.org/y'));
    }

    /**
     * A prepared text does not keep the server busy.
     */
    public function test_long_text(): void {
        $html = str_repeat('<div class="interactive-content"><p>h5p ', 5000)
            . str_repeat('[h5p id=', 20000) . str_repeat('<p> ', 20000);
        $start = hrtime(true);
        $this->assertSame([], scanner::find($html));
        $this->assertLessThan(10, (hrtime(true) - $start) / 1e9);
    }
}
