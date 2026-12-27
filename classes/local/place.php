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
 * One place in the book together with the file that belongs there.
 *
 * @package    booktool_importh5p
 * @copyright  2027 ETH Zurich
 * @author     Nexterday {@link https://github.com/nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class place {
    /** @var string what else a person should know, ready to print as text */
    public string $detail = '';
    /** @var bool whether the content bank of the course has this file already */
    public bool $inbank = false;

    /**
     * Constructor.
     *
     * @param int $chapterid chapter
     * @param marker $marker where it is in the text
     * @param status $status what will happen, or has happened
     * @param item|null $item file, when there is one
     */
    public function __construct(
        /** @var int chapter */
        public readonly int $chapterid,
        /** @var marker where it is in the text */
        public readonly marker $marker,
        /** @var status what will happen, or has happened */
        public status $status,
        /** @var item|null file, when there is one */
        public readonly ?item $item = null,
    ) {
    }
}
