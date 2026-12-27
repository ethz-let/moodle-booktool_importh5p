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
 * One place in a chapter where the source showed an H5P.
 *
 * @package    booktool_importh5p
 * @copyright  2027 ETH Zurich
 * @author     Nexterday {@link https://github.com/nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class marker {
    /**
     * Constructor.
     *
     * @param int $offset first byte in the text of the chapter
     * @param int $length number of bytes to replace
     * @param int $id id in the source, 0 when unknown
     * @param string $slug short name in the source, empty when unknown
     * @param string $source address of the source book, empty when the place does not name it
     * @param bool $block whether the place stands on its own, outside of running text
     */
    public function __construct(
        /** @var int first byte in the text of the chapter */
        public readonly int $offset,
        /** @var int number of bytes to replace */
        public readonly int $length,
        /** @var int id in the source, 0 when unknown */
        public readonly int $id,
        /** @var string short name in the source, empty when unknown */
        public readonly string $slug,
        /** @var string address of the source book, empty when the place does not name it */
        public readonly string $source,
        /** @var bool whether the place stands on its own, outside of running text */
        public readonly bool $block,
    ) {
    }

    /**
     * Name of the H5P as the source wrote it.
     *
     * @return string
     */
    public function name(): string {
        return $this->id ? (string) $this->id : $this->slug;
    }
}
