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
 * Compares a book with a package. It only reads.
 *
 * @package    booktool_importh5p
 * @copyright  2027 ETH Zurich
 * @author     Nexterday {@link https://github.com/nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class planner {
    /** @var bool[] installed content types, and whether each is switched on */
    private array $types = [];
    /** @var string[] names of content types that are switched off in some version */
    private array $off = [];
    /** @var item[][] files by id */
    private array $byid = [];
    /** @var item[][] files by short name */
    private array $byslug = [];
    /** @var bool whether this person may install content types */
    private bool $mayinstall;
    /** @var int[] contents of the content bank by hash of their file */
    private array $inbank = [];

    /**
     * Constructor.
     *
     * @param package $package exported files
     * @param target $target book and choices
     */
    public function __construct(
        /** @var package exported files */
        private readonly package $package,
        /** @var target book and choices */
        private readonly target $target,
    ) {
        global $DB;
        foreach ($package->items as $item) {
            if ($item->id) {
                $this->byid[$item->id][] = $item;
            }
            if ($item->slug !== '') {
                $this->byslug[\core_text::strtolower($item->slug)][] = $item;
            }
        }
        $libraries = $DB->get_recordset('h5p_libraries', null, '', 'id, machinename, majorversion, minorversion, enabled');
        foreach ($libraries as $library) {
            $name = "$library->machinename $library->majorversion.$library->minorversion";
            $this->types[$name] = true;
            if (!$library->enabled) {
                $this->off[$library->machinename] = $library->machinename;
            }
        }
        $libraries->close();
        $this->mayinstall = has_capability('moodle/h5p:updatelibraries', $target->filecontext());
        if ($target->storage === target::BANK) {
            $this->inbank = bank::files($target->coursecontext, array_filter(array_column($package->items, 'hash')));
        }
    }

    /**
     * Files of the package that the content bank has already.
     *
     * @return int[] id of the content by hash of its file
     */
    public function inbank(): array {
        return $this->inbank;
    }

    /**
     * Makes the plan.
     *
     * @return plan
     */
    public function plan(): plan {
        global $DB;
        $chapters = $DB->get_records('book_chapters', ['bookid' => $this->target->cm->instance], 'pagenum, id');
        $found = array_map(fn(\stdClass $chapter): array => scanner::find((string) $chapter->content), $chapters);
        $sources = [];
        foreach (array_merge(...array_values($found)) as $marker) {
            $sources[$marker->source] = $marker->source;
        }
        unset($sources['']);
        $shown = $this->shown();
        $places = [];
        foreach ($found as $chapterid => $markers) {
            foreach ($markers as $marker) {
                $places[] = $this->place((int) $chapterid, $marker, count($sources) > 1);
            }
        }
        return new plan(
            $this->target,
            $chapters,
            $places,
            $this->unused($places, $shown),
            $this->missing($places),
            $this->warnings($places, $sources),
            $this->fingerprint($chapters, $places),
            $this->earlier($chapters, $shown),
        );
    }

    /**
     * Finds the file for one place.
     *
     * @param int $chapterid chapter
     * @param marker $marker where it is in the text
     * @param bool $mixed whether the book has embed code from several source books
     * @return place
     */
    private function place(int $chapterid, marker $marker, bool $mixed): place {
        // Ids start at 1 in every source book, so a number alone could bring the wrong exercise.
        $wanted = $this->target->source;
        if ($marker->source !== '' && ($wanted === '' ? $mixed : $marker->source !== $wanted)) {
            $place = new place($chapterid, $marker, status::FOREIGN);
            $place->detail = $marker->source;
            return $place;
        }
        if (!$marker->id && $marker->slug === '') {
            return new place($chapterid, $marker, status::NOID);
        }
        $items = $marker->id
            ? ($this->byid[$marker->id] ?? [])
            : ($this->byslug[\core_text::strtolower($marker->slug)] ?? []);
        if (!$items) {
            $place = new place($chapterid, $marker, status::NOFILE);
            $place->detail = $this->package->absent[$marker->id] ?? '';
            return $place;
        }
        if (count(array_unique(array_column($items, 'hash'))) > 1) {
            $place = new place($chapterid, $marker, status::CONFLICT, reset($items));
            $place->detail = implode(', ', array_column($items, 'path'));
            return $place;
        }
        return $this->check(new place($chapterid, $marker, status::READY, reset($items)));
    }

    /**
     * Checks whether Moodle can show the file.
     *
     * @param place $place place with a file
     * @return place the same place
     */
    private function check(place $place): place {
        $item = $place->item;
        $place->inbank = isset($this->inbank[$item->hash]);
        if ($item->problem) {
            $place->status = status::INVALID;
            $place->detail = get_string($item->problem, 'booktool_importh5p');
            return $place;
        }
        if (isset($this->off[explode(' ', $item->type)[0]])) {
            $place->status = status::DISABLED;
            $place->detail = $item->type;
            return $place;
        }
        $missing = $this->absent($item);
        if ($missing) {
            $place->status = $this->mayinstall ? status::INSTALL : status::NEEDSTYPE;
            $place->detail = implode(', ', $missing);
        }
        return $place;
    }

    /**
     * Content types a file needs and Moodle does not have.
     *
     * @param item $item file
     * @return string[]
     */
    private function absent(item $item): array {
        return $this->still_missing($item->needs);
    }

    /**
     * Files that no place asks for and that no chapter shows already.
     *
     * @param place[] $places all places
     * @param bool[][] $used chapters that show a file, by hash
     * @return item[]
     */
    private function unused(array $places, array $used): array {
        foreach ($places as $place) {
            if ($place->item) {
                $used[$place->item->hash] = [];
                $used['id' . $place->item->id] = [];
            }
        }
        return array_values(array_filter(
            $this->package->items,
            fn(item $item): bool => !isset($used[$item->hash]) && !($item->id && isset($used['id' . $item->id])),
        ));
    }

    /**
     * Files that the chapters have already, as copies or as references to the content bank.
     *
     * @return bool[][] ids of the chapters as keys, by hash
     */
    private function shown(): array {
        global $DB;
        $rows = $DB->get_records_sql(
            "SELECT f.id, f.contenthash, f.itemid, r.reference
               FROM {files} f
          LEFT JOIN {files_reference} r ON r.id = f.referencefileid
              WHERE f.contextid = :context AND f.component = 'mod_book' AND f.filearea = 'chapter' AND f.filename <> '.'",
            ['context' => $this->target->context->id],
        );
        $hashes = [];
        $contents = [];
        // On the command line nothing else has loaded this class yet.
        $storage = get_file_storage();
        foreach ($rows as $row) {
            // Moodle does not keep the hash of a file with its references.
            $source = $row->reference === null ? [] : $storage::unpack_reference($row->reference);
            if (($source['component'] ?? '') === 'contentbank') {
                $contents[(int) $source['itemid']][(int) $row->itemid] = true;
            } else {
                $hashes[$row->contenthash][(int) $row->itemid] = true;
            }
        }
        foreach (array_chunk(array_keys($contents), 1000) as $ids) {
            [$insql, $params] = $DB->get_in_or_equal($ids);
            $select = "component = 'contentbank' AND filearea = 'public' AND filename <> '.' AND itemid $insql";
            foreach ($DB->get_records_select('files', $select, $params, '', 'id, contenthash, itemid') as $row) {
                $hashes[$row->contenthash] = ($hashes[$row->contenthash] ?? []) + $contents[(int) $row->itemid];
            }
        }
        return $hashes;
    }

    /**
     * How far an earlier import came. The chapters themselves tell it, so it is right after a crash as well.
     *
     * @param \stdClass[] $chapters all chapters
     * @param bool[][] $shown chapters that show a file, by hash
     * @return int[] number of files by chapter
     */
    private function earlier(array $chapters, array $shown): array {
        $counts = array_fill_keys(array_keys($chapters), 0);
        foreach (array_unique(array_filter(array_column($this->package->items, 'hash'))) as $hash) {
            foreach (array_keys($shown[$hash] ?? []) as $chapterid) {
                if (isset($counts[$chapterid])) {
                    $counts[$chapterid]++;
                }
            }
        }
        return array_filter($counts);
    }

    /**
     * Content types that are missing for the whole book.
     *
     * @param place[] $places all places
     * @return string[]
     */
    private function missing(array $places): array {
        $missing = [];
        foreach ($places as $place) {
            if ($place->status === status::INSTALL || $place->status === status::NEEDSTYPE) {
                $missing = array_merge($missing, $this->absent($place->item));
            }
        }
        $missing = array_unique($missing);
        sort($missing);
        return $missing;
    }

    /**
     * Those of some content types that Moodle does not have.
     *
     * @param string[] $names content types as "name major.minor"
     * @return string[]
     */
    public function still_missing(array $names): array {
        return array_values(array_filter($names, fn(string $name): bool => !isset($this->types[$name])));
    }

    /**
     * Things about the site or the book that a person should know first.
     *
     * @param place[] $places all places
     * @param string[] $sources addresses in embed codes
     * @return string[]
     */
    private function warnings(array $places, array $sources): array {
        global $CFG;
        require_once($CFG->libdir . '/filterlib.php');
        $warnings = [];
        if ($places && !array_key_exists('displayh5p', filter_get_active_in_context($this->target->context))) {
            $warnings[] = get_string('warning:filter', 'booktool_importh5p');
        }
        if ($this->target->source === '' && count($sources) === 1) {
            $warnings[] = get_string('warning:source', 'booktool_importh5p', reset($sources));
        }
        return $warnings;
    }

    /**
     * Changes whenever the import would do something else than the person has seen.
     *
     * @param \stdClass[] $chapters all chapters
     * @param place[] $places all places
     * @return string
     */
    private function fingerprint(array $chapters, array $places): string {
        $state = [$this->package->hash, $this->target->cm->id, $this->target->storage, $this->target->source];
        foreach ($chapters as $chapter) {
            $state[] = $chapter->id . ' ' . sha1((string) $chapter->content);
        }
        foreach ($places as $place) {
            $state[] = $place->status->value . ' ' . $place->detail;
        }
        return sha1(json_encode($state, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE));
    }
}
