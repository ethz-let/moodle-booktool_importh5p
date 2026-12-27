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
 * Who may import H5P into a book.
 *
 * @package    booktool_importh5p
 * @copyright  2027 ETH Zurich
 * @author     Nexterday {@link https://github.com/nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class access {
    /** @var string[] What a person needs in the book itself. */
    private const NEEDED = ['booktool/importh5p:import', 'mod/book:edit', 'moodle/h5p:deploy'];

    /**
     * Whether the current person may use the import in this book.
     *
     * @param \context_module $context context of the book
     * @return bool
     */
    public static function can_import(\context_module $context): bool {
        return has_all_capabilities(self::NEEDED, $context);
    }

    /**
     * Stops unless the current person may use the import in this book.
     *
     * @param \context_module $context context of the book
     */
    public static function require_import(\context_module $context): void {
        foreach (self::NEEDED as $capability) {
            require_capability($capability, $context);
        }
    }

    /**
     * Why files cannot go to the content bank of the course, as a key of a language string.
     *
     * @param \context_course $context context of the course
     * @return string|null null when everything is in place
     */
    public static function bank_problem(\context_course $context): ?string {
        if (!has_all_capabilities(['moodle/contentbank:access', 'moodle/contentbank:upload'], $context)) {
            return 'bank:nopermission';
        }
        if (!in_array('h5p', (new \core_contentbank\contentbank())->get_enabled_content_types())) {
            return 'bank:h5poff';
        }
        if (!has_capability('contenttype/h5p:upload', $context)) {
            return 'bank:nopermission';
        }
        return self::bank_repository() ? null : 'bank:repositoryoff';
    }

    /**
     * Id of the repository that lets chapters refer to the content bank.
     *
     * @return int 0 when it is switched off
     */
    public static function bank_repository(): int {
        global $DB;
        $sql = "SELECT MIN(i.id)
                  FROM {repository_instances} i
                  JOIN {repository} r ON r.id = i.typeid
                 WHERE r.type = :type AND r.visible = 1";
        return (int) $DB->get_field_sql($sql, ['type' => 'contentbank']);
    }
}
