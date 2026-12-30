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
 * Carries out a plan.
 *
 * @package    booktool_importh5p
 * @copyright  2027 ETH Zurich
 * @author     Nexterday {@link https://github.com/nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class importer {
    /** @var \stored_file[] files that are stored already, by hash */
    private array $stored = [];
    /** @var string[] reasons why Moodle refused a file, by hash */
    private array $refused = [];
    /** @var \file_storage */
    private \file_storage $fs;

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
        $this->fs = get_file_storage();
    }

    /**
     * Imports what the person has seen in the dry run.
     *
     * Every chapter is finished before the next one starts. After an interruption a second run does the rest.
     *
     * @param string $fingerprint fingerprint of the plan the person agreed to
     * @param \Closure|null $progress called with the number of finished places and the number of all
     * @param int $seconds no new chapter is started after this time, 0 for no limit. At least one chapter is always done
     * @return plan plan with the results, or null when something has changed since the dry run
     */
    public function run(string $fingerprint, ?\Closure $progress = null, int $seconds = 0): ?plan {
        global $DB, $SESSION;
        $cm = $this->target->cm;
        $messages = $SESSION->core_h5p_messages ?? null;
        $lock = \core\lock\lock_config::get_lock_factory('booktool_importh5p')->get_lock('book' . $cm->instance, 10);
        if (!$lock) {
            throw new \moodle_exception('error:locked', 'booktool_importh5p');
        }
        $changed = false;
        try {
            $planner = new planner($this->package, $this->target);
            $plan = $planner->plan();
            if (!hash_equals($plan->fingerprint, $fingerprint)) {
                return null;
            }
            $this->stored = array_map(fn(int $id): \stored_file => bank::file($id), $planner->inbank());
            $count = 0;
            $all = $plan->ready();
            $end = time() + $seconds;
            foreach ($plan->chapters as $chapter) {
                $places = array_filter(
                    $plan->places,
                    fn(place $place): bool => $place->chapterid === (int) $chapter->id && $place->status->usable(),
                );
                // Only after a change, or a step with nothing but refused files would be repeated for ever.
                if ($places && $seconds && $changed && time() >= $end) {
                    break;
                }
                if ($places) {
                    \core_php_time_limit::raise(600);
                    $changed = $this->fill($chapter, $places) || $changed;
                    $count += count($places);
                    if ($progress) {
                        $progress($count, $all);
                    }
                }
            }
            if ($plan->missingtypes) {
                $plan->missingtypes = (new planner($this->package, $this->target))->still_missing($plan->missingtypes);
            }
            return $plan;
        } finally {
            if ($changed) {
                $DB->execute('UPDATE {book} SET revision = revision + 1 WHERE id = ?', [$cm->instance]);
            }
            $this->clean();
            $lock->release();
            // Moodle collects what it says about a file here. It would appear on the next H5P page of this person.
            unset($SESSION->core_h5p_messages);
            if ($messages !== null) {
                $SESSION->core_h5p_messages = $messages;
            }
        }
    }

    /**
     * Fills the places of one chapter.
     *
     * @param \stdClass $chapter chapter as it was planned
     * @param place[] $places places to fill
     * @return bool whether the chapter was changed
     */
    private function fill(\stdClass $chapter, array $places): bool {
        global $DB;
        foreach ($places as $place) {
            $this->store($place);
        }
        $places = array_filter($places, fn(place $place): bool => $place->status->usable());
        if (!$places) {
            return false;
        }
        $names = [];
        $transaction = $DB->start_delegated_transaction();
        try {
            $current = $DB->get_record('book_chapters', ['id' => $chapter->id]);
            if (!$current || $current->content !== $chapter->content) {
                $transaction->allow_commit();
                $this->fail($places, get_string('failed:changed', 'booktool_importh5p'));
                return false;
            }
            // From the end to the start, so that the positions stay right.
            foreach (array_reverse($places) as $place) {
                $marker = $place->marker;
                $name = $this->attach($place->item, (int) $chapter->id);
                $names[$name] = $place->item->hash;
                $current->content = substr_replace(
                    $current->content,
                    self::html($name, $marker->block),
                    $marker->offset,
                    $marker->length,
                );
            }
            $current->timemodified = time();
            $DB->update_record('book_chapters', $current);
            $transaction->allow_commit();
        } catch (\Throwable $e) {
            $transaction->rollback($e);
        }
        foreach ($places as $place) {
            $place->status = status::DONE;
            $place->detail = '';
        }
        $book = $DB->get_record('book', ['id' => $current->bookid], '*', MUST_EXIST);
        \mod_book\event\chapter_updated::create_from_chapter($book, $this->target->context, $current)->trigger();
        foreach ($names as $name => $hash) {
            $this->unpack($name, (int) $chapter->id, $hash);
        }
        return true;
    }

    /**
     * Unpacks an H5P now instead of at the first visit.
     *
     * When a whole class opens a chapter at once, Moodle unpacks the same H5P for several people, stores it twice and
     * refuses all but one of those who write its export file. So both steps are done here, while nobody looks at it.
     *
     * @param string $filename file of the chapter
     * @param int $chapterid chapter
     * @param string $hash hash of the file
     */
    private function unpack(string $filename, int $chapterid, string $hash): void {
        $url = \moodle_url::make_pluginfile_url($this->target->context->id, 'mod_book', 'chapter', $chapterid, '/', $filename);
        $messages = new \stdClass();
        $factory = new \core_h5p\factory();
        // Imports into other books can have the same file, and Moodle does not expect that it is written twice at once.
        $lock = \core\lock\lock_config::get_lock_factory('booktool_importh5p')->get_lock('file' . $hash, 10);
        try {
            [, $id] = \core_h5p\api::create_content_from_pluginfile_url(
                $url->out(false),
                new \stdClass(),
                $factory,
                $messages,
                true,
                true,
            );
            if ($id) {
                $content = $factory->get_core()->loadContent($id);
                $factory->get_core()->filterParameters($content);
            }
        } catch (\Throwable $e) {
            // The chapter is complete, and Moodle tries again at the first visit.
            debugging($e->getMessage(), DEBUG_DEVELOPER, $e->getTrace());
        } finally {
            if ($lock) {
                $lock->release();
            }
        }
    }

    /**
     * What a chapter contains where an H5P is shown. The editor of Moodle writes the same.
     *
     * @param string $filename file of the chapter
     * @param bool $block whether the place stands on its own
     * @return string
     */
    private static function html(string $filename, bool $block): string {
        $tag = $block ? 'div' : 'span';
        return "<$tag class=\"h5p-placeholder\" contenteditable=\"false\">@@PLUGINFILE@@/$filename</$tag>";
    }

    /**
     * Brings the file of a place into Moodle, once for each file.
     *
     * @param place $place place to fill
     */
    private function store(place $place): void {
        $item = $place->item;
        if (!isset($this->stored[$item->hash]) && !isset($this->refused[$item->hash])) {
            $file = $this->temporary($item);
            try {
                $reason = $this->validate($file, $place->status === status::INSTALL);
                if ($reason !== null) {
                    $this->refused[$item->hash] = $reason;
                } else if ($this->target->storage === target::BANK) {
                    $this->stored[$item->hash] = bank::add($this->target->coursecontext, $file, $item->title);
                } else {
                    $this->stored[$item->hash] = $file;
                }
            } catch (\Throwable $e) {
                debugging($e->getMessage(), DEBUG_DEVELOPER, $e->getTrace());
                $this->refused[$item->hash] = get_string('failed:refused', 'booktool_importh5p');
            }
        }
        if (isset($this->refused[$item->hash])) {
            $this->fail([$place], $this->refused[$item->hash]);
        }
    }

    /**
     * Lets Moodle check a file, and installs missing content types when that was planned.
     *
     * @param \stored_file $file file that belongs to the current person
     * @param bool $install whether to install content types
     * @return string|null reason for a refusal
     */
    private function validate(\stored_file $file, bool $install): ?string {
        \core_h5p\local\library\autoloader::register();
        $may = \core_h5p\helper::can_update_library($file);
        $factory = new \core_h5p\factory();
        if (\core_h5p\api::is_valid_package($file, !$may, false, $factory)) {
            if ($install && $may) {
                // Without the content, which is unpacked once the chapter has the file.
                \core_h5p\helper::save_h5p(new \core_h5p\factory(), $file, new \stdClass(), false, true);
            }
            return null;
        }
        $messages = array_column((array) $factory->get_framework()->getMessages('error'), 'message');
        $text = trim(html_entity_decode(strip_tags(implode(' ', $messages)), ENT_QUOTES | ENT_HTML5));
        return $text === '' ? get_string('failed:refused', 'booktool_importh5p') : shorten_text($text, 500);
    }

    /**
     * Stores a file for the time of the import. The current person owns it, so Moodle checks the rights of that person.
     *
     * @param item $item file of the package
     * @return \stored_file
     */
    private function temporary(item $item): \stored_file {
        global $USER;
        $path = $this->package->extract($item);
        $record = [
            'contextid' => $this->target->filecontext()->id,
            'component' => 'booktool_importh5p',
            'filearea' => 'import',
            'itemid' => $this->target->cm->id,
            'filepath' => '/' . $item->hash . '/',
            'filename' => $item->filename(),
            'userid' => $USER->id,
        ];
        $old = $this->fs->get_file(...array_values(array_slice($record, 0, 6)));
        if ($old) {
            // Left behind by an interrupted import.
            $old->delete();
        }
        $file = $this->fs->create_file_from_pathname($record, $path);
        @unlink($path);
        return $file;
    }

    /**
     * Gives a chapter its file: a reference to the content bank or a copy.
     *
     * @param item $item file of the package
     * @param int $chapterid chapter
     * @return string name of the file in the chapter
     */
    private function attach(item $item, int $chapterid): string {
        global $USER;
        $stored = $this->stored[$item->hash];
        $record = [
            'contextid' => $this->target->context->id,
            'component' => 'mod_book',
            'filearea' => 'chapter',
            'itemid' => $chapterid,
            'filepath' => '/',
            'filename' => $item->filename(),
            'userid' => $USER->id,
        ];
        for ($number = 2; $old = $this->fs->get_file(...array_values(array_slice($record, 0, 6))); $number++) {
            if ($old->get_contenthash() === $item->hash) {
                return $record['filename'];
            }
            $record['filename'] = preg_replace('~\.h5p$~', "-v$number.h5p", $item->filename());
        }
        if ($this->target->storage === target::BANK) {
            $reference = \file_storage::pack_reference([
                'contextid' => $stored->get_contextid(),
                'component' => $stored->get_component(),
                'filearea' => $stored->get_filearea(),
                'itemid' => $stored->get_itemid(),
                'filepath' => $stored->get_filepath(),
                'filename' => $stored->get_filename(),
            ]);
            $this->fs->create_file_from_reference($record, access::bank_repository(), $reference);
        } else {
            $this->fs->create_file_from_storedfile($record, $stored);
        }
        return $record['filename'];
    }

    /**
     * Notes why places stay as they are.
     *
     * @param place[] $places places
     * @param string $reason text for people
     */
    private function fail(array $places, string $reason): void {
        foreach ($places as $place) {
            $place->status = status::FAILED;
            $place->detail = $reason;
        }
    }

    /**
     * Removes the files that were stored for the time of the import.
     */
    private function clean(): void {
        $this->fs->delete_area_files(
            $this->target->filecontext()->id,
            'booktool_importh5p',
            'import',
            $this->target->cm->id,
        );
    }
}
