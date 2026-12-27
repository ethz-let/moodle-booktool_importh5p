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
 * The book that receives the H5P files, and the choices for this run.
 *
 * @package    booktool_importh5p
 * @copyright  2027 ETH Zurich
 * @author     Nexterday {@link https://github.com/nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class target {
    /** @var string One file in the content bank, and chapters refer to it. */
    public const BANK = 'bank';
    /** @var string A copy in every chapter. */
    public const CHAPTER = 'chapter';

    /** @var \context_module context of the book */
    public readonly \context_module $context;
    /** @var \context_course context of the course */
    public readonly \context_course $coursecontext;
    /** @var string address of the source book, ready to compare, or empty */
    public readonly string $source;

    /**
     * Constructor.
     *
     * @param \stdClass $cm course module of the book
     * @param string $storage one of the constants of this class
     * @param string $source address of the source book, or empty
     */
    public function __construct(
        /** @var \stdClass course module of the book */
        public readonly \stdClass $cm,
        /** @var string one of the constants of this class */
        public readonly string $storage = self::BANK,
        string $source = '',
    ) {
        if (!in_array($storage, [self::BANK, self::CHAPTER], true)) {
            throw new \coding_exception('Unknown storage');
        }
        $this->context = \context_module::instance($cm->id);
        $this->coursecontext = \context_course::instance($cm->course);
        $this->source = trim($source) === '' ? '' : scanner::source($source);
    }

    /**
     * Context that will own the H5P files. Rights are checked there.
     *
     * @return \context
     */
    public function filecontext(): \context {
        return $this->storage === self::BANK ? $this->coursecontext : $this->context;
    }
}
