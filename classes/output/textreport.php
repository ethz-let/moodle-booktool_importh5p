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

namespace booktool_importh5p\output;

/**
 * Writes the report of a book for the command line.
 *
 * @package    booktool_importh5p
 * @copyright  2027 ETH Zurich
 * @author     Nexterday {@link https://github.com/nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class textreport {
    /**
     * Writes one book for reading.
     *
     * @param array $book report as built by the command line script
     */
    public static function write(array $book): void {
        mtrace('');
        if (isset($book['error'])) {
            mtrace("#{$book['cmid']}: {$book['error']}");
            return;
        }
        mtrace("#{$book['cmid']} {$book['book']}");
        foreach ($book['figures'] as $name => $value) {
            mtrace("  $name: $value");
        }
        foreach ($book['notes'] as $note) {
            mtrace("  $note");
        }
        foreach ($book['warnings'] as $warning) {
            mtrace("  ! $warning");
        }
        $chapter = 0;
        foreach ($book['places'] as $place) {
            if ($place['chapterid'] !== $chapter) {
                $chapter = $place['chapterid'];
                mtrace("  {$place['chapter']}");
            }
            $about = trim("{$place['title']} {$place['type']}");
            $line = "    [{$place['h5p']}] " . ($about === '' ? '' : "$about - ") . $place['label'];
            mtrace($place['detail'] === '' ? $line : "$line: {$place['detail']}");
        }
        if ($book['missingtypes']) {
            mtrace('  ' . get_string('missingtypes', 'booktool_importh5p') . ': ' . implode(', ', $book['missingtypes']));
        }
        if ($book['unused']) {
            mtrace('  ' . get_string('unused', 'booktool_importh5p') . ': ' . implode(', ', $book['unused']));
        }
    }

    /**
     * Writes all books as CSV, one line for each place.
     *
     * @param array[] $books reports
     */
    public static function csv(array $books): void {
        $out = fopen('php://output', 'w');
        fputcsv($out, ['cmid', 'book', 'chapterid', 'chapter', 'h5p', 'title', 'type', 'status', 'detail'], ',', '"', '');
        foreach ($books as $book) {
            if (isset($book['error'])) {
                fputcsv($out, self::safe([$book['cmid'], '', '', '', '', '', '', 'error', $book['error']]), ',', '"', '');
            }
            foreach ($book['places'] ?? [] as $place) {
                unset($place['label']);
                fputcsv($out, self::safe([$book['cmid'], $book['book'], ...array_values($place)]), ',', '"', '');
            }
        }
        fclose($out);
    }

    /**
     * Keeps a spreadsheet from running a title as a formula.
     *
     * @param array $values values of a line
     * @return string[]
     */
    private static function safe(array $values): array {
        return array_map(fn($value): string => preg_replace('~^(?=[=+\-@\t\r])~', "'", (string) $value), $values);
    }
}
