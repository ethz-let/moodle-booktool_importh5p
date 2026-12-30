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
     * The rule is the one of the content bank. Its own is_view_allowed() cannot be asked, because for H5P it unpacks
     * the file, and a dry run must not write.
     *
     * @param \context_course $context context of the course
     * @param string[] $hashes hashes to look for
     * @return int[] id of the content by hash of its file
     */
    public static function files(\context_course $context, array $hashes): array {
        global $DB, $USER;
        if (!$hashes) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal(array_unique($hashes), SQL_PARAMS_NAMED);
        $sql = "SELECT f.id AS fileid, f.contenthash, c.id, c.visibility, c.usercreated
                  FROM {files} f
                  JOIN {contentbank_content} c ON c.id = f.itemid AND c.contextid = f.contextid
                 WHERE f.contextid = :context AND f.component = 'contentbank' AND f.filearea = 'public'
                       AND f.filename <> '.' AND c.contenttype = 'contenttype_h5p'
                       AND f.contenthash $insql
              ORDER BY c.id";
        $files = [];
        $unlisted = has_capability('moodle/contentbank:viewunlistedcontent', $context);
        $shown = (bool) get_user_preferences('core_contentbank_displayunlisted', 1);
        foreach ($DB->get_records_sql($sql, $params + ['context' => $context->id]) as $row) {
            // The oldest one wins, so that a second run takes the same.
            $public = (int) $row->visibility === \core_contentbank\content::VISIBILITY_PUBLIC;
            $visible = $public || ($shown && ($unlisted || (int) $row->usercreated === (int) $USER->id));
            if ($visible && !isset($files[$row->contenthash])) {
                $files[$row->contenthash] = (int) $row->id;
            }
        }
        return $files;
    }

    /**
     * Adds a file, unless somebody else has added the same one since the plan was made.
     *
     * @param \context_course $context context of the course
     * @param \stored_file $file checked by Moodle on the way
     * @param string $title name for people
     * @return \stored_file file in the content bank
     */
    public static function add(\context_course $context, \stored_file $file, string $title): \stored_file {
        global $USER;
        // Imports into several books of a course can run at once. Without the lock the worst is a second copy.
        $lock = \core\lock\lock_config::get_lock_factory('booktool_importh5p')->get_lock('bank' . $context->id, 60);
        try {
            $hash = $file->get_contenthash();
            $present = self::files($context, [$hash]);
            if ($present) {
                return self::file($present[$hash]);
            }
            $content = (new \core_contentbank\contentbank())->create_content_from_file($context, (int) $USER->id, $file);
            if ($title !== '') {
                $content->set_name($title);
            }
            return $content->get_file();
        } finally {
            if ($lock) {
                $lock->release();
            }
        }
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
