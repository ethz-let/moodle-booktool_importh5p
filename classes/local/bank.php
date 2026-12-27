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
 * H5P files in the content bank of a course.
 *
 * @package    booktool_importh5p
 * @copyright  2027 ETH Zurich
 * @author     Nexterday {@link https://github.com/nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class bank {
    /**
     * Files the current person can see there, by hash.
     *
     * @param \context_course $context context of the course
     * @return int[] id of the content by hash of its file
     */
    public static function files(\context_course $context): array {
        global $DB;
        $sql = "SELECT f.id AS fileid, f.contenthash, c.id
                  FROM {files} f
                  JOIN {contentbank_content} c ON c.id = f.itemid AND c.contextid = f.contextid
                 WHERE f.contextid = :context AND f.component = 'contentbank' AND f.filearea = 'public'
                       AND f.filename <> '.' AND c.contenttype = 'contenttype_h5p'
              ORDER BY c.id DESC";
        $files = [];
        $contentbank = new \core_contentbank\contentbank();
        foreach ($DB->get_records_sql($sql, ['context' => $context->id]) as $row) {
            if ($contentbank->get_content_from_id((int) $row->id)->is_view_allowed()) {
                // The oldest one wins, so that a second run takes the same.
                $files[$row->contenthash] = (int) $row->id;
            }
        }
        return $files;
    }

    /**
     * Adds a file.
     *
     * @param \context_course $context context of the course
     * @param \stored_file $file checked by Moodle on the way
     * @param string $title name for people
     * @return \stored_file file in the content bank
     */
    public static function add(\context_course $context, \stored_file $file, string $title): \stored_file {
        global $USER;
        $content = (new \core_contentbank\contentbank())->create_content_from_file($context, (int) $USER->id, $file);
        if ($title !== '') {
            $content->set_name($title);
        }
        return $content->get_file();
    }

    /**
     * File of a content.
     *
     * @param int $contentid content
     * @return \stored_file
     */
    public static function file(int $contentid): \stored_file {
        return (new \core_contentbank\contentbank())->get_content_from_id($contentid)->get_file();
    }
}
