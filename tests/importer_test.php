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

namespace booktool_importh5p;

use booktool_importh5p\local\bank;
use booktool_importh5p\local\importer;
use booktool_importh5p\local\package;
use booktool_importh5p\local\plan;
use booktool_importh5p\local\planner;
use booktool_importh5p\local\status;
use booktool_importh5p\local\target;
use booktool_importh5p\output\report;

#[\PHPUnit\Framework\Attributes\CoversClass(\booktool_importh5p\local\importer::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\booktool_importh5p\local\bank::class)]
/**
 * Tests for the import.
 *
 * @package    booktool_importh5p
 * @copyright  2027 ETH Zurich
 * @author     Nexterday {@link https://github.com/nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \booktool_importh5p\local\importer
 * @covers     \booktool_importh5p\local\bank
 */
final class importer_test extends \advanced_testcase {
    /** @var \booktool_importh5p_generator */
    private \booktool_importh5p_generator $generator;
    /** @var \stdClass course */
    private \stdClass $course;
    /** @var \stdClass teacher */
    private \stdClass $teacher;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->generator = $this->getDataGenerator()->get_plugin_generator('booktool_importh5p');
        $this->course = $this->getDataGenerator()->create_course();
        $this->teacher = $this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher');
        $this->setUser($this->teacher);
        $this->generator->install_type('H5P.Test');
    }

    /**
     * Plans and imports at once.
     *
     * @param \stdClass $cm course module of the book
     * @param array $files content of the ZIP file
     * @param string $storage where to store the files
     * @return plan
     */
    private function import(\stdClass $cm, array $files, string $storage = target::BANK): plan {
        $package = new package($this->generator->zip($files));
        $target = new target($cm, $storage);
        return (new importer($package, $target))->run((new planner($package, $target))->plan()->fingerprint);
    }

    /**
     * Texts of the chapters.
     *
     * @param \stdClass $cm course module of the book
     * @return string[]
     */
    private function texts(\stdClass $cm): array {
        global $DB;
        return array_values($DB->get_records_menu('book_chapters', ['bookid' => $cm->instance], 'pagenum', 'id, content'));
    }

    /**
     * Files of the chapters.
     *
     * @param \stdClass $cm course module of the book
     * @return \stored_file[]
     */
    private function files(\stdClass $cm): array {
        $context = \context_module::instance($cm->id);
        $files = get_file_storage()->get_area_files($context->id, 'mod_book', 'chapter', false, 'itemid, filename', false);
        return array_values($files);
    }

    /**
     * One file in the content bank, and every chapter refers to it.
     */
    public function test_content_bank(): void {
        global $DB;
        $cm = $this->generator->book($this->course, [
            '<h2>Ä</h2><p>[h5p id="1"]</p><p>Then [h5p id="2"] and [h5p id="1"].</p>',
            '<p>Nothing</p>',
            '[h5p id="1"] [h5p id="99"]',
        ]);
        $revision = $DB->get_field('book', 'revision', ['id' => $cm->instance]);
        $sink = $this->redirectEvents();
        $plan = $this->import($cm, [
            'one-1.h5p' => $this->generator->h5p('Cells & more'),
            'two-2.h5p' => $this->generator->h5p('Two'),
            'spare-3.h5p' => $this->generator->h5p('Spare'),
        ]);
        $events = array_filter($sink->get_events(), fn($event): bool => $event instanceof \mod_book\event\chapter_updated);

        $this->assertSame([4, 1, 0], [$plan->done(), $plan->open(), $plan->ready()]);
        $one = '@@PLUGINFILE@@/one-1.h5p';
        $this->assertSame([
            '<h2>Ä</h2><div class="h5p-placeholder" contenteditable="false">' . $one . '</div><p>Then '
                . '<span class="h5p-placeholder" contenteditable="false">@@PLUGINFILE@@/two-2.h5p</span> and '
                . '<span class="h5p-placeholder" contenteditable="false">' . $one . '</span>.</p>',
            '<p>Nothing</p>',
            '<span class="h5p-placeholder" contenteditable="false">' . $one . '</span> [h5p id="99"]',
        ], $this->texts($cm));
        $this->assertCount(2, $events);
        $this->assertEquals($revision + 1, $DB->get_field('book', 'revision', ['id' => $cm->instance]));

        $names = $DB->get_fieldset_select('contentbank_content', 'name', 'contextid = ?', [
            \context_course::instance($this->course->id)->id,
        ]);
        sort($names);
        $this->assertSame(['Cells & more', 'Two'], $names);
        $files = $this->files($cm);
        $this->assertCount(3, $files);
        foreach ($files as $file) {
            $this->assertTrue($file->is_external_file());
            $this->assertEquals($this->teacher->id, $file->get_userid());
        }
        $this->assertSame(0, $DB->count_records('files', ['component' => 'booktool_importh5p']));
    }

    /**
     * Copies in the chapters leave the content bank alone.
     */
    public function test_copies(): void {
        global $DB;
        $cm = $this->generator->book($this->course, ['[h5p id="1"]', '[h5p id="1"]']);
        $plan = $this->import($cm, ['1.h5p' => $this->generator->h5p('One')], target::CHAPTER);
        $this->assertSame(2, $plan->done());
        $files = $this->files($cm);
        $this->assertCount(2, $files);
        $this->assertFalse($files[0]->is_external_file());
        $this->assertSame('one-1.h5p', $files[0]->get_filename());
        $this->assertEquals($this->teacher->id, $files[0]->get_userid());
        $this->assertSame(0, $DB->count_records('contentbank_content'));
        $this->assertSame(0, $DB->count_records('files', ['component' => 'booktool_importh5p']));
    }

    /**
     * A second book and a second run use the same file of the content bank.
     */
    public function test_repeat(): void {
        global $DB;
        $files = ['1.h5p' => $this->generator->h5p('One')];
        $first = $this->generator->book($this->course, ['[h5p id="1"]']);
        $second = $this->generator->book($this->course, ['[h5p id="1"]']);
        $this->import($first, $files);
        $before = $this->texts($first);
        $repeated = $this->import($first, $files);
        $this->assertSame([], $repeated->places);
        // The chapter shows the file, so it is not one that nobody asks for.
        $this->assertSame([], $repeated->unused);
        $this->assertSame($before, $this->texts($first));
        $this->assertSame(1, $this->import($second, $files)->done());
        $this->assertSame(1, $DB->count_records('contentbank_content'));
    }

    /**
     * Nothing is left to unpack for the first visitors, who may be a whole class.
     *
     * @dataProvider unpacked
     * @param string $storage where to store the files
     */
    public function test_unpacked(string $storage): void {
        global $DB;
        $cm = $this->generator->book($this->course, ['[h5p id="1"] [h5p id="1"]', '[h5p id="1"]']);
        $this->import($cm, ['1.h5p' => $this->generator->h5p('One')], $storage);
        // One for each file of a chapter, also when it refers to the content bank.
        $this->assertSame(2, $DB->count_records('h5p'));
        $chapterid = $DB->get_field('book_chapters', 'id', ['bookid' => $cm->instance, 'pagenum' => 2]);
        $context = \context_module::instance($cm->id);
        $url = \moodle_url::make_pluginfile_url($context->id, 'mod_book', 'chapter', $chapterid, '/', 'one-1.h5p');
        [, $h5p] = \core_h5p\api::get_content_from_pluginfile_url($url->out(false), true, true);
        $this->assertNotEmpty($h5p->filtered);
        $exports = get_file_storage()->get_area_files(\context_system::instance()->id, 'core_h5p', 'export', 0, 'id', false);
        $this->assertCount(2, $exports);
    }

    /**
     * Data for test_unpacked.
     *
     * @return array[]
     */
    public static function unpacked(): array {
        return ['content bank' => [target::BANK], 'copies' => [target::CHAPTER]];
    }

    /**
     * An import in steps does one chapter at least, and the next dry run knows where to go on.
     */
    public function test_steps(): void {
        $files = ['1.h5p' => $this->generator->h5p('One'), '2.h5p' => $this->generator->h5p('Two')];
        $cm = $this->generator->book($this->course, ['[h5p id="1"]', '[h5p id="9"]', '[h5p id="2"]', '[h5p id="1"]']);
        $package = new package($this->generator->zip($files));
        $target = new target($cm);
        $seen = [];
        $rest = 3;
        $plan = (new planner($package, $target))->plan();
        $this->assertSame([], $plan->earlier);
        $this->assertSame([], (new report($plan, ['import' => 1]))->notes());
        while ($plan->ready()) {
            $this->assertSame($rest--, $plan->ready());
            $seen[] = $plan->chapters[$plan->next()]->pagenum;
            // The time is over after the first chapter.
            $done = (new importer($package, $target))->run($plan->fingerprint, fn() => sleep(1), 1);
            $this->assertSame(1, $done->done());
            $plan = (new planner($package, $target))->plan();
        }
        $this->assertEquals([1, 3, 4], $seen);
        $this->assertSame([1, 1, 1], array_values($plan->earlier));
        $this->assertNull($plan->next());
        $this->assertSame(1, $plan->open());
        $notes = (new report($plan, ['import' => 1]))->notes();
        $this->assertCount(1, $notes);
        $this->assertStringContainsString('Imported earlier: 3 H5P of this ZIP file in 3 chapters', $notes[0]);
    }

    /**
     * A file that another import has added meanwhile is not added again.
     */
    public function test_added_meanwhile(): void {
        global $DB, $USER;
        $context = \context_course::instance($this->course->id);
        $file = get_file_storage()->create_file_from_string([
            'contextid' => $context->id, 'component' => 'booktool_importh5p', 'filearea' => 'import', 'itemid' => 0,
            'filepath' => '/', 'filename' => 'one-1.h5p', 'userid' => $USER->id,
        ], $this->generator->h5p('One'));
        $first = bank::add($context, $file, 'One');
        $this->assertEquals($first->get_id(), bank::add($context, $file, 'One')->get_id());
        $this->assertSame(1, $DB->count_records('contentbank_content'));
    }

    /**
     * What the import has installed is no longer named as missing.
     */
    public function test_installed_types_are_not_missing(): void {
        $this->setAdminUser();
        $cm = $this->generator->book($this->course, ['[h5p id="1"]']);
        $plan = $this->import($cm, ['1.h5p' => $this->generator->h5p('One', 'H5P.New')]);
        $this->assertSame(1, $plan->done());
        $this->assertSame([], $plan->missingtypes);
    }

    /**
     * An existing file of the same name with other content is not replaced.
     */
    public function test_name_is_taken(): void {
        global $DB;
        $cm = $this->generator->book($this->course, ['[h5p id="1"]']);
        $chapterid = $DB->get_field('book_chapters', 'id', ['bookid' => $cm->instance]);
        get_file_storage()->create_file_from_string([
            'contextid' => \context_module::instance($cm->id)->id, 'component' => 'mod_book', 'filearea' => 'chapter',
            'itemid' => $chapterid, 'filepath' => '/', 'filename' => 'one-1.h5p',
        ], 'own file');
        $this->import($cm, ['1.h5p' => $this->generator->h5p('One')]);
        $this->assertStringContainsString('@@PLUGINFILE@@/one-1-v2.h5p', $this->texts($cm)[0]);
        $this->assertSame('own file', $this->files($cm)[1]->get_content() === 'own file' ? 'own file'
            : $this->files($cm)[0]->get_content());
    }

    /**
     * Nothing happens when the book is not what the person has seen.
     */
    public function test_changed_since_dry_run(): void {
        global $DB;
        $cm = $this->generator->book($this->course, ['[h5p id="1"]']);
        $package = new package($this->generator->zip(['1.h5p' => $this->generator->h5p('One')]));
        $target = new target($cm);
        $fingerprint = (new planner($package, $target))->plan()->fingerprint;
        $DB->set_field('book_chapters', 'content', 'New [h5p id="1"]', ['bookid' => $cm->instance]);
        $this->assertNull((new importer($package, $target))->run($fingerprint));
        $this->assertSame(['New [h5p id="1"]'], $this->texts($cm));
        $this->assertSame(0, $DB->count_records('contentbank_content'));
    }

    /**
     * A file that Moodle refuses stays out, the others are imported.
     */
    public function test_refused_file(): void {
        global $SESSION;
        $cm = $this->generator->book($this->course, ['[h5p id="1"] [h5p id="2"]']);
        // Moodle collects messages about files in the session, and the page has closed it by then.
        $messages = serialize($SESSION->core_h5p_messages ?? null);
        $plan = $this->import($cm, [
            '1.h5p' => $this->generator->h5p('Bad', 'H5P.Test', ['content/evil.php' => '<?php']),
            '2.h5p' => $this->generator->h5p('Good'),
        ]);
        $this->assertSame([status::FAILED, status::DONE], array_column($plan->places, 'status'));
        $this->assertNotSame('', $plan->places[0]->detail);
        $this->assertStringStartsWith('[h5p id="1"] <span', $this->texts($cm)[0]);
        $this->assertCount(1, $this->files($cm));
        $this->assertSame($messages, serialize($SESSION->core_h5p_messages ?? null));
    }

    /**
     * New content types come in only with the right to install them, wherever the files go.
     *
     * @dataProvider storages
     * @param string $storage where to store the files
     */
    public function test_content_types(string $storage): void {
        global $DB;
        $files = ['1.h5p' => $this->generator->h5p('One', 'H5P.New')];
        $cm = $this->generator->book($this->course, ['[h5p id="1"]']);
        $this->assertSame(status::NEEDSTYPE, $this->import($cm, $files, $storage)->places[0]->status);
        $this->assertFalse($DB->record_exists('h5p_libraries', ['machinename' => 'H5P.New']));
        $this->assertSame(['[h5p id="1"]'], $this->texts($cm));

        $this->setAdminUser();
        $this->assertSame(status::DONE, $this->import($cm, $files, $storage)->places[0]->status);
        $this->assertTrue($DB->record_exists('h5p_libraries', ['machinename' => 'H5P.New']));
    }

    /**
     * Data for test_content_types.
     *
     * @return array[]
     */
    public static function storages(): array {
        return ['content bank' => [target::BANK], 'chapters' => [target::CHAPTER]];
    }

    /**
     * A student sees the H5P in the chapter.
     *
     * @dataProvider storages
     * @param string $storage where to store the files
     */
    public function test_student_sees_it(string $storage): void {
        global $CFG, $DB, $PAGE;
        require_once($CFG->libdir . '/filterlib.php');
        filter_set_global_state('displayh5p', TEXTFILTER_ON);
        $cm = $this->generator->book($this->course, ['<p>[h5p id="1"]</p>']);
        $this->import($cm, ['1.h5p' => $this->generator->h5p('One')], $storage);

        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'student'));
        $PAGE = new \moodle_page();
        $PAGE->set_url('/');
        $context = \context_module::instance($cm->id);
        $chapter = $DB->get_record('book_chapters', ['bookid' => $cm->instance]);
        $text = file_rewrite_pluginfile_urls(
            $chapter->content,
            'pluginfile.php',
            $context->id,
            'mod_book',
            'chapter',
            $chapter->id,
        );
        $html = format_text($text, $chapter->contentformat, ['noclean' => true, 'context' => $context]);
        $this->assertSame(1, substr_count($html, '<iframe'));

        $PAGE = new \moodle_page();
        $url = "$CFG->wwwroot/pluginfile.php/$context->id/mod_book/chapter/$chapter->id/one-1.h5p";
        $messages = new \stdClass();
        [, $h5pid] = \core_h5p\api::create_content_from_pluginfile_url($url, new \stdClass(), new \core_h5p\factory(), $messages);
        $this->assertNotEmpty($h5pid);
    }

    /**
     * A copy of the book keeps its H5P.
     */
    public function test_duplicate(): void {
        global $CFG;
        require_once($CFG->dirroot . '/course/lib.php');
        $cm = $this->generator->book($this->course, ['[h5p id="1"]']);
        $this->import($cm, ['1.h5p' => $this->generator->h5p('One')]);
        $this->setAdminUser();
        $formatactions = \core_courseformat\formatactions::cm($this->course->id);
        $copy = method_exists($formatactions, 'duplicate')
            ? $formatactions->duplicate($cm->id)
            : duplicate_module($this->course, get_fast_modinfo($this->course)->get_cm($cm->id));
        $files = $this->files(get_coursemodule_from_id('book', $copy->id));
        $this->assertCount(1, $files);
        $this->assertSame($this->files($cm)[0]->get_contenthash(), $files[0]->get_contenthash());
    }

    /**
     * Two imports into one book do not run side by side.
     */
    public function test_lock(): void {
        global $CFG;
        $CFG->lock_factory = '\\core\\lock\\file_lock_factory';
        $cm = $this->generator->book($this->course, ['[h5p id="1"]']);
        $lock = \core\lock\lock_config::get_lock_factory('booktool_importh5p')->get_lock('book' . $cm->instance, 0);
        try {
            $this->import($cm, ['1.h5p' => $this->generator->h5p('One')]);
            $this->fail('No exception');
        } catch (\moodle_exception $e) {
            $this->assertSame('error:locked', $e->errorcode);
        } finally {
            $lock->release();
        }
        $this->assertSame(['[h5p id="1"]'], $this->texts($cm));
    }
}
