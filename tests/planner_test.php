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

use booktool_importh5p\local\access;
use booktool_importh5p\local\bank;
use booktool_importh5p\local\package;
use booktool_importh5p\local\plan;
use booktool_importh5p\local\planner;
use booktool_importh5p\local\status;
use booktool_importh5p\local\target;
use booktool_importh5p\output\report;
use booktool_importh5p\output\textreport;

#[\PHPUnit\Framework\Attributes\CoversClass(\booktool_importh5p\local\planner::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\booktool_importh5p\local\plan::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\booktool_importh5p\local\place::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\booktool_importh5p\local\status::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\booktool_importh5p\local\target::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\booktool_importh5p\local\access::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\booktool_importh5p\output\report::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\booktool_importh5p\output\textreport::class)]
/**
 * Tests for the dry run.
 *
 * @package    booktool_importh5p
 * @copyright  2027 ETH Zurich
 * @author     Nexterday {@link https://github.com/nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \booktool_importh5p\local\planner
 * @covers     \booktool_importh5p\local\plan
 * @covers     \booktool_importh5p\local\place
 * @covers     \booktool_importh5p\local\status
 * @covers     \booktool_importh5p\local\target
 * @covers     \booktool_importh5p\local\access
 * @covers     \booktool_importh5p\output\report
 * @covers     \booktool_importh5p\output\textreport
 */
final class planner_test extends \advanced_testcase {
    /** @var \booktool_importh5p_generator */
    private \booktool_importh5p_generator $generator;
    /** @var \stdClass course */
    private \stdClass $course;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->generator = $this->getDataGenerator()->get_plugin_generator('booktool_importh5p');
        $this->course = $this->getDataGenerator()->create_course();
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher'));
        $this->generator->install_type('H5P.Test');
    }

    /**
     * Plans a book with one chapter.
     *
     * @param string $html text of the chapter
     * @param array $files content of the ZIP file
     * @param string $source address of the source book
     * @return plan
     */
    private function plan(string $html, array $files, string $source = ''): plan {
        $cm = $this->generator->book($this->course, [$html]);
        return (new planner(new package($this->generator->zip($files)), new target($cm, target::BANK, $source)))->plan();
    }

    /**
     * Every result a place can have before the import.
     */
    public function test_status(): void {
        global $DB;
        $this->generator->install_type('H5P.Off');
        $DB->set_field('h5p_libraries', 'enabled', 0, ['machinename' => 'H5P.Off']);
        $plan = $this->plan(
            '[h5p id="1"] [h5p id="2"] [h5p id="3"] [h5p id="4"] [h5p id="5"] [h5p id="6"] [h5p id="7"] [h5p] [h5p x="1"]'
            . ' [h5p slug="Named"]',
            [
                'a-1.h5p' => $this->generator->h5p('One'),
                'b-3.h5p' => $this->generator->h5p('Three'),
                'c-3.h5p' => $this->generator->h5p('Another three'),
                '4.h5p' => 'damaged',
                '5.h5p' => $this->generator->h5p('Five', 'H5P.New'),
                '6.h5p' => $this->generator->h5p('Six', 'H5P.Off'),
                '7.h5p' => $this->generator->h5p('One'),
                'named-8.h5p' => $this->generator->h5p('Eight'),
                'spare-9.h5p' => $this->generator->h5p('Nine'),
            ],
        );
        $this->assertSame(
            ['ready', 'nofile', 'conflict', 'invalid', 'needstype', 'disabled', 'ready', 'noid', 'ready'],
            array_map(fn($place): string => $place->status->value, $plan->places),
        );
        $this->assertSame(3, $plan->ready());
        $this->assertSame(6, $plan->open());
        $this->assertSame(['H5P.New 1.0'], $plan->missingtypes);
        $this->assertSame(['spare-9.h5p'], array_column($plan->unused, 'path'));
    }

    /**
     * Only a person who may install content types is offered to do so.
     */
    public function test_install_needs_the_right(): void {
        $files = ['5.h5p' => $this->generator->h5p('Five', 'H5P.New')];
        $this->assertSame(status::NEEDSTYPE, $this->plan('[h5p id="5"]', $files)->places[0]->status);
        $this->setAdminUser();
        $this->assertSame(status::INSTALL, $this->plan('[h5p id="5"]', $files)->places[0]->status);
    }

    /**
     * The same number in two source books is not the same H5P.
     */
    public function test_sources(): void {
        $embed = fn(string $book): string =>
            "<iframe src=\"https://b.example.org/$book/wp-admin/admin-ajax.php?action=h5p_embed&id=1\"></iframe>";
        $files = ['1.h5p' => $this->generator->h5p('One')];

        $plan = $this->plan($embed('bio'), $files);
        $this->assertSame(status::READY, $plan->places[0]->status);
        $this->assertStringContainsString('b.example.org/bio', implode(' ', $plan->warnings));

        $plan = $this->plan($embed('bio') . $embed('chem') . '[h5p id="1"]', $files);
        $this->assertSame([status::FOREIGN, status::FOREIGN, status::READY], array_column($plan->places, 'status'));

        $plan = $this->plan($embed('bio') . $embed('chem'), $files, 'https://b.example.org/chem/');
        $this->assertSame([status::FOREIGN, status::READY], array_column($plan->places, 'status'));
    }

    /**
     * The page starts with the places that need somebody, and keeps the order of the book otherwise.
     */
    public function test_report_order(): void {
        global $PAGE;
        $plan = $this->plan('[h5p id="1"] [h5p id="8"] [h5p id="1"] [h5p id="9"]', ['1.h5p' => $this->generator->h5p('One')]);
        $data = (new report($plan))->export_for_template($PAGE->get_renderer('core'));
        $this->assertSame(['8', '9', '1', '1'], array_column($data['rows'], 'h5p'));
        $this->assertSame(['1', '8', '1', '9'], array_column((new report($plan))->rows(), 'h5p'));
    }

    /**
     * Notices link to their chapter. Those of several chapters and an embed code still belong to one book.
     */
    public function test_notices_of_several_chapters(): void {
        $html = '<iframe src="https://b.example.org/bio/wp-admin/admin-ajax.php?action=h5p_embed&id=1"></iframe>';
        foreach (['chapter/cells', 'chapter/tissue', 'back-matter/glossary'] as $path) {
            $html .= '<div class="textbox interactive-content"><p>Excluded: '
                . "<a href=\"https://b.example.org/bio/$path/#h5p-1\">link</a></p></div>";
        }
        $files = ['1.h5p' => $this->generator->h5p('One')];
        foreach (['', 'https://b.example.org/bio/'] as $source) {
            $plan = $this->plan($html, $files, $source);
            $this->assertCount(4, $plan->places);
            $this->assertSame(4, $plan->ready());
        }
    }

    /**
     * Contents of the bank that are not in the package cost nothing.
     */
    public function test_large_content_bank(): void {
        global $DB, $USER;
        $cm = $this->generator->book($this->course, ['[h5p id="1"]']);
        $package = new package($this->generator->zip(['1.h5p' => $this->generator->h5p('One')]));
        $target = new target($cm);
        (new planner($package, $target))->plan();
        $reads = $DB->perf_get_reads();
        (new planner($package, $target))->plan();
        $few = $DB->perf_get_reads() - $reads;

        $this->getDataGenerator()->get_plugin_generator('core_contentbank')->generate_contentbank_data(
            'contenttype_h5p',
            20,
            (int) $USER->id,
            \context_course::instance($this->course->id),
        );
        $reads = $DB->perf_get_reads();
        (new planner($package, $target))->plan();
        $this->assertLessThanOrEqual($few, $DB->perf_get_reads() - $reads);
    }

    /**
     * An unlisted file of somebody else is not used, one of the same person is.
     */
    public function test_unlisted_content(): void {
        global $DB;
        $context = \context_course::instance($this->course->id);
        $file = get_file_storage()->create_file_from_string([
            'contextid' => $context->id, 'component' => 'booktool_importh5p', 'filearea' => 'import', 'itemid' => 0,
            'filepath' => '/', 'filename' => '1.h5p',
        ], $this->generator->h5p('One'));
        bank::add($context, $file, 'One');
        $DB->set_field('contentbank_content', 'visibility', \core_contentbank\content::VISIBILITY_UNLISTED);
        $hash = $file->get_contenthash();
        $this->assertCount(1, bank::files($context, [$hash]));
        assign_capability('moodle/contentbank:viewunlistedcontent', CAP_PREVENT, $this->role('editingteacher'), $context, true);
        $this->assertCount(1, bank::files($context, [$hash]));
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher'));
        $this->assertSame([], bank::files($context, [$hash]));
    }

    /**
     * Id of a role.
     *
     * @param string $shortname short name
     * @return int
     */
    private function role(string $shortname): int {
        global $DB;
        return (int) $DB->get_field('role', 'id', ['shortname' => $shortname], MUST_EXIST);
    }

    /**
     * A dry run writes to no table.
     */
    public function test_nothing_is_written(): void {
        global $DB;
        $path = $this->generator->zip(['1.h5p' => $this->generator->h5p('One')]);
        $cm = $this->generator->book($this->course, ['[h5p id="1"]']);
        // The content bank has the file, but nobody has opened it, so Moodle has not unpacked it yet.
        $file = get_file_storage()->create_file_from_pathname([
            'contextid' => \context_course::instance($this->course->id)->id, 'component' => 'booktool_importh5p',
            'filearea' => 'import', 'itemid' => 0, 'filepath' => '/', 'filename' => '1.h5p',
        ], (new package($path))->extract((new package($path))->items[0]));
        bank::add(\context_course::instance($this->course->id), $file, 'One');
        $DB->delete_records('h5p');
        $writes = $DB->perf_get_writes();
        $plan = (new planner(new package($path), new target($cm)))->plan();
        $this->assertSame($writes, $DB->perf_get_writes());
        $this->assertSame(1, $plan->ready());
    }

    /**
     * The fingerprint follows what the person has seen.
     */
    public function test_fingerprint(): void {
        global $DB;
        $package = new package($this->generator->zip(['1.h5p' => $this->generator->h5p('One')]));
        $cm = $this->generator->book($this->course, ['[h5p id="1"]', 'Other']);
        $print = fn(string $storage = target::BANK): string =>
            (new planner($package, new target($cm, $storage)))->plan()->fingerprint;
        $first = $print();
        $this->assertSame($first, $print());
        $this->assertNotSame($first, $print(target::CHAPTER));
        $DB->set_field('book_chapters', 'content', 'Changed', ['bookid' => $cm->instance, 'pagenum' => 2]);
        $this->assertNotSame($first, $print());
    }

    /**
     * The filter that shows H5P can be off in a book.
     */
    public function test_filter_warning(): void {
        global $CFG;
        require_once($CFG->libdir . '/filterlib.php');
        $files = ['1.h5p' => $this->generator->h5p('One')];
        filter_set_global_state('displayh5p', TEXTFILTER_ON);
        $this->assertSame([], $this->plan('[h5p id="1"]', $files)->warnings);
        filter_set_global_state('displayh5p', TEXTFILTER_DISABLED);
        $this->assertCount(1, $this->plan('[h5p id="1"]', $files)->warnings);
    }

    /**
     * Titles of files and chapters appear as text on the page, once escaped.
     */
    public function test_report_escapes(): void {
        global $DB, $PAGE;
        $cm = $this->generator->book($this->course, ['[h5p id="1"] [h5p id="2"]']);
        $DB->set_field('book_chapters', 'title', 'Cells & <img src=x onerror=alert(1)>', ['bookid' => $cm->instance]);
        $package = new package($this->generator->zip([
            'a"onclick="x-1.h5p' => $this->generator->h5p('<img src=x onerror=alert(2)> A & B, p<0.05'),
            '<img src=x>.h5p' => 'x',
        ]));
        $PAGE->set_url('/');
        $renderer = $PAGE->get_renderer('core');
        $report = new report((new planner($package, new target($cm)))->plan(), ['id' => $cm->id]);
        $html = $renderer->render_from_template('booktool_importh5p/report', $report->export_for_template($renderer));
        $this->assertStringNotContainsString('<img', $html);
        $this->assertStringNotContainsString('&amp;amp;', $html);
        $this->assertStringContainsString('A &amp; B, p&lt;0.05', $html);
    }

    /**
     * A title cannot become a formula in a spreadsheet.
     */
    public function test_csv(): void {
        $plan = $this->plan('[h5p id="1"]', ['1.h5p' => $this->generator->h5p('=1+1')]);
        $this->expectOutputRegex("~,'=1\\+1,~");
        textreport::csv([
            ['cmid' => 1, 'book' => 'B', 'places' => (new report($plan))->rows()],
            ['cmid' => 2, 'error' => 'Broken'],
        ]);
    }

    /**
     * Who may use the import.
     */
    public function test_access(): void {
        $cm = $this->generator->book($this->course, ['x']);
        $context = \context_module::instance($cm->id);
        $coursecontext = \context_course::instance($this->course->id);
        $this->assertTrue(access::can_import($context));
        $this->assertNull(access::bank_problem($coursecontext));

        $role = $this->getDataGenerator()->create_role();
        assign_capability('moodle/contentbank:upload', CAP_PROHIBIT, $role, $coursecontext);
        role_assign($role, $GLOBALS['USER']->id, $coursecontext);
        $this->assertSame('bank:nopermission', access::bank_problem($coursecontext));
        assign_capability('moodle/h5p:deploy', CAP_PROHIBIT, $role, $coursecontext);
        $this->assertFalse(access::can_import($context));

        foreach (['teacher', 'student'] as $other) {
            $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, $other));
            $this->assertFalse(access::can_import($context));
        }
        $this->expectException(\required_capability_exception::class);
        access::require_import($context);
    }

    /**
     * The repository behind the references can be switched off.
     */
    public function test_repository_off(): void {
        global $DB;
        $DB->set_field('repository', 'visible', 0, ['type' => 'contentbank']);
        $this->assertSame('bank:repositoryoff', access::bank_problem(\context_course::instance($this->course->id)));
    }

    /**
     * Every text that the code builds a key for exists.
     */
    public function test_texts_exist(): void {
        foreach (status::cases() as $status) {
            $this->assertNotSame('', $status->label());
        }
        $keys = ['bank:nopermission', 'bank:h5poff', 'problem:toobig', 'problem:nozip', 'problem:noh5p', 'privacy:metadata'];
        foreach ($keys as $key) {
            $this->assertTrue(get_string_manager()->string_exists($key, 'booktool_importh5p'), $key);
        }
    }
}
