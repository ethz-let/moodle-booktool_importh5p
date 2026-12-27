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
 * One H5P file of the package.
 *
 * @package    booktool_importh5p
 * @copyright  2027 ETH Zurich
 * @author     Nexterday {@link https://github.com/nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class item {
    /** @var string title from the file, for people */
    public string $title = '';
    /** @var string main content type, such as "H5P.Blanks 1.14" */
    public string $type = '';
    /** @var string[] content types the file needs, as "name major.minor" */
    public array $needs = [];
    /** @var string hash of the file, as Moodle calculates it */
    public string $hash = '';
    /** @var string|null key of the language string that says what is wrong with the file */
    public ?string $problem = null;

    /**
     * Constructor.
     *
     * @param int $index position in the package
     * @param string $path path in the package
     * @param int $id id in the source, 0 when unknown
     * @param string $slug short name in the source, empty when unknown
     */
    public function __construct(
        /** @var int position in the package */
        public readonly int $index,
        /** @var string path in the package */
        public readonly string $path,
        /** @var int id in the source, 0 when unknown */
        public readonly int $id,
        /** @var string short name in the source, empty when unknown */
        public readonly string $slug,
    ) {
    }

    /**
     * Name for the file in Moodle. It has only signs the H5P filter finds in an address.
     *
     * @return string
     */
    public function filename(): string {
        $name = \core_text::specialtoascii($this->slug !== '' ? $this->slug : $this->title);
        $name = trim(preg_replace('~[^a-z0-9]+~', '-', strtolower($name)), '-');
        $name = trim(substr($name, 0, 80), '-');
        return ($name === '' ? 'h5p' : $name) . ($this->id ? '-' . $this->id : '') . '.h5p';
    }
}
