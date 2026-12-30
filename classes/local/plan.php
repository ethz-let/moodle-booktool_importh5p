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
 * What an import would do. After the import it says what was done.
 *
 * @package    booktool_importh5p
 * @copyright  2027 ETH Zurich
 * @author     Nexterday {@link https://github.com/nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class plan {
    /**
     * Constructor.
     *
     * @param target $target book and choices
     * @param \stdClass[] $chapters all chapters by id
     * @param place[] $places all places in the order of the book
     * @param item[] $unused files that no chapter asks for
     * @param string[] $missingtypes content types that are not installed
     * @param string[] $warnings texts about the whole run
     * @param string $fingerprint changes when book, package, rights or choices change
     * @param int[] $earlier number of files of the package that each chapter had before, by chapter in the order of the book
     */
    public function __construct(
        /** @var target book and choices */
        public readonly target $target,
        /** @var \stdClass[] all chapters by id */
        public readonly array $chapters,
        /** @var place[] all places in the order of the book */
        public readonly array $places,
        /** @var item[] files that no chapter asks for */
        public readonly array $unused,
        /** @var string[] content types that are not installed, shorter after an import that installed some */
        public array $missingtypes,
        /** @var string[] texts about the whole run */
        public readonly array $warnings,
        /** @var string changes when book, package, rights or choices change */
        public readonly string $fingerprint,
        /** @var int[] number of files of the package that each chapter had before, by chapter in the order of the book */
        public readonly array $earlier = [],
    ) {
    }

    /**
     * The first chapter that still has something to import.
     *
     * @return int|null id of the chapter
     */
    public function next(): ?int {
        foreach ($this->places as $place) {
            if ($place->status->usable()) {
                return $place->chapterid;
            }
        }
        return null;
    }

    /**
     * Number of places that can be filled now.
     *
     * @return int
     */
    public function ready(): int {
        return count(array_filter($this->places, fn(place $place): bool => $place->status->usable()));
    }

    /**
     * Number of places that need somebody.
     *
     * @return int
     */
    public function open(): int {
        return count(array_filter($this->places, fn(place $place): bool => $place->status->open()));
    }

    /**
     * Number of places that were filled.
     *
     * @return int
     */
    public function done(): int {
        return count(array_filter($this->places, fn(place $place): bool => $place->status === status::DONE));
    }
}
