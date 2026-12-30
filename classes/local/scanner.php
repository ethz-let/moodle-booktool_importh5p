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

namespace booktool_importh5p\local;

/**
 * Finds the places in a chapter where the source showed an H5P.
 *
 * @package    booktool_importh5p
 * @copyright  2027 ETH Zurich
 * @author     Nexterday {@link https://github.com/nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class scanner {
    /** @var string Embed code that WordPress offers for copying, with the script that sets its height. */
    private const EMBED = '~<iframe\b[^>]*\bsrc\s*=\s*(["\'])(?<url>[^"\'>]*\bh5p_embed\b[^"\'>]*)\1[^>]*>[^<]*</iframe>'
        . '(?:\s*<script\b[^>]*h5p-resizer\.js[^>]*>\s*</script>)?~i';

    /** @var string What a page of WordPress contains in place of the shortcode. */
    private const RENDERED = '~<div\b[^>]*\bclass\s*=\s*["\']h5p-(?:iframe-wrapper["\'][^>]*>\s*<iframe|content["\'])'
        . '[^>]*\bdata-content-id\s*=\s*["\'](?<id>\d+)["\'][^>]*>\s*(?:</iframe>\s*)?</div>~i';

    /** @var string Link to an H5P that Pressbooks writes into the notice of an export. Linear, so no input can make it hang. */
    private const ANCHOR = '~<a\b[^>]*\bhref\s*=\s*["\'](?<url>[^"\'#>]*)#h5p-(?<id>\d+)["\'][^>]*>~i';

    /** @var string The shortcode. Two brackets are the way to write about it without using it. */
    private const SHORTCODE = '~(?<!\[)\[h5p(?<attributes>(?:\s|&nbsp;|\x{00A0})[^\[\]]{1,500})\](?!\])(?:\[/h5p\])?~iu';

    /**
     * All places in the order of the text.
     *
     * @param string $html text of a chapter
     * @return marker[]
     */
    public static function find(string $html): array {
        if (stripos($html, 'h5p') === false) {
            return [];
        }
        $found = self::notices($html);
        foreach (self::matches(self::RENDERED, $html) as $match) {
            $found[] = self::marker($html, $match, (int) $match['id'][0], '', '', true);
        }
        foreach (self::matches(self::EMBED, $html) as $match) {
            $url = html_entity_decode($match['url'][0], ENT_QUOTES | ENT_HTML5);
            $id = preg_match('~[?&]id=(\d+)~', $url, $number) ? (int) $number[1] : 0;
            $found[] = self::marker($html, $match, $id, '', self::source($url), false);
        }
        foreach (self::matches(self::SHORTCODE, $html) as $match) {
            [$id, $slug] = self::attributes($match['attributes'][0]);
            $found[] = self::marker($html, $match, $id, $slug, '', false);
        }
        usort($found, fn(marker $a, marker $b): int => $a->offset <=> $b->offset);
        $end = 0;
        return array_values(array_filter($found, function (marker $marker) use (&$end): bool {
            if ($marker->offset < $end) {
                return false;
            }
            $end = $marker->offset + $marker->length;
            return true;
        }));
    }

    /**
     * Finds the Pressbooks "excluded" notices. The enclosing notice box is found with string functions,
     * so that no text, however it is built, can make a regular expression hang.
     *
     * @param string $html text of a chapter
     * @return marker[]
     */
    private static function notices(string $html): array {
        if (stripos($html, 'interactive-content') === false) {
            return [];
        }
        $anchors = [];
        if (preg_match_all(self::ANCHOR, $html, $anchors, PREG_SET_ORDER | PREG_OFFSET_CAPTURE) === false) {
            throw new \moodle_exception('error:unreadablechapter', 'booktool_importh5p', '', preg_last_error_msg());
        }
        $markers = [];
        foreach ($anchors as $anchor) {
            [$text, $start] = $anchor[0];
            // The notice box is a flat div, so the nearest <div ...> before and the first </div> after enclose it.
            $open = strripos(substr($html, 0, $start), '<div');
            if ($open === false) {
                continue;
            }
            $tag = substr($html, $open, (int) strpos($html, '>', $open) - $open + 1);
            $inside = substr($html, $open, $start - $open);
            if (stripos($tag, 'interactive-content') === false || stripos($inside, '</div>') !== false) {
                continue;
            }
            $close = stripos($html, '</div>', $start + strlen($text));
            if ($close === false) {
                continue;
            }
            $close += strlen('</div>');
            $markers[] = new marker($open, $close - $open, (int) $anchor['id'][0], '', self::source($anchor['url'][0]), true);
        }
        return $markers;
    }

    /**
     * Address of a source book in a form that can be compared.
     *
     * A notice links to the chapter it comes from, so the part of the address below the book is cut off as well.
     *
     * @param string $url any address below the book
     * @return string host and folder, without protocol, query and closing slash
     */
    public static function source(string $url): string {
        $url = trim(html_entity_decode($url, ENT_QUOTES | ENT_HTML5));
        $url = preg_replace(['~^[a-z]+:~i', '~^//~', '~[?#].*$~s', '~/wp-admin(/.*)?$~is'], '', $url);
        $url = preg_replace('~/(?:chapter|part|front-matter|back-matter)/[^/]+/*$~i', '', $url);
        [$host, $path] = explode('/', $url . '/', 2);
        return rtrim(\core_text::strtolower($host) . '/' . $path, '/');
    }

    /**
     * Runs one pattern. A text the engine gives up on is an error, not a text without H5P.
     *
     * @param string $pattern regular expression
     * @param string $html text of a chapter
     * @return array[] matches with offsets
     */
    private static function matches(string $pattern, string $html): array {
        $matches = [];
        if (preg_match_all($pattern, $html, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE) === false) {
            throw new \moodle_exception('error:unreadablechapter', 'booktool_importh5p', '', preg_last_error_msg());
        }
        return $matches;
    }

    /**
     * Builds a marker and takes the paragraph with it when nothing else is in there.
     *
     * @param string $html text of a chapter
     * @param array $match match with offsets
     * @param int $id id in the source
     * @param string $slug short name in the source
     * @param string $source address of the source book
     * @param bool $block whether the match is a block of its own
     * @return marker
     */
    private static function marker(string $html, array $match, int $id, string $slug, string $source, bool $block): marker {
        [$text, $start] = $match[0];
        $end = $start + strlen($text);
        // An id of the paragraph can be the target of a link, so such a paragraph stays.
        $before = substr($html, max(0, $start - 300), min(300, $start));
        $after = substr($html, $end, 300);
        if (
            preg_match('~<p(?:\s(?![^>]*\bid\s*=)[^>]*)?>(?:\s|&nbsp;)*$~i', $before, $open)
            && preg_match('~^(?:\s|&nbsp;|<br\s*/?>)*</p>~i', $after, $close)
        ) {
            $start -= strlen($open[0]);
            $end += strlen($close[0]);
            $block = true;
        }
        return new marker($start, $end - $start, $id, $slug, $source, $block);
    }

    /**
     * Reads id and short name from a shortcode, whatever quotation marks an editor made of it.
     *
     * @param string $text attributes as written
     * @return array id and short name
     */
    private static function attributes(string $text): array {
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5);
        $text = strip_tags(preg_replace('~[\x{201C}-\x{201F}\x{2018}-\x{201B}\x{2032}\x{2033}\x{00AB}\x{00BB}]~u', '"', $text));
        $id = preg_match('~\bid\s*=\s*["\']*\s*(\d{1,18})\b~i', $text, $match) ? (int) $match[1] : 0;
        $slug = preg_match('~\bslug\s*=\s*["\']*\s*([^"\'\s]{1,127})~i', $text, $match) ? $match[1] : '';
        return [$id, $slug];
    }
}
