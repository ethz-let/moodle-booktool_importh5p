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
 * What the import will do, or did, with one place in a chapter.
 *
 * @package    booktool_importh5p
 * @copyright  2027 ETH Zurich
 * @author     Nexterday {@link https://github.com/nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
enum status: string {
    // The file is there and can be embedded.
    case READY = 'ready';
    // As ready, and missing content types will be installed on the way.
    case INSTALL = 'install';
    // Embedded.
    case DONE = 'done';
    // The package has no file for this id.
    case NOFILE = 'nofile';
    // Two different files claim this id.
    case CONFLICT = 'conflict';
    // The embed code points to another source book.
    case FOREIGN = 'foreign';
    // Neither a number nor a known short name.
    case NOID = 'noid';
    // The file is not a usable H5P package.
    case INVALID = 'invalid';
    // Content types are missing, and this person may not install them.
    case NEEDSTYPE = 'needstype';
    // The administrator switched the content type off.
    case DISABLED = 'disabled';
    // Moodle refused the file during the import.
    case FAILED = 'failed';

    /**
     * Whether the place can be filled.
     *
     * @return bool
     */
    public function usable(): bool {
        return $this === self::READY || $this === self::INSTALL;
    }

    /**
     * Whether somebody has to look at the place.
     *
     * @return bool
     */
    public function open(): bool {
        return !$this->usable() && $this !== self::DONE;
    }

    /**
     * Short name for people.
     *
     * @return string
     */
    public function label(): string {
        return get_string('status:' . $this->value, 'booktool_importh5p');
    }
}
