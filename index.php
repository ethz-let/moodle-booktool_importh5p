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

/**
 * Imports H5P into the chapters of a book: form, dry run and import.
 *
 * @package    booktool_importh5p
 * @copyright  2027 ETH Zurich
 * @author     Nexterday {@link https://github.com/nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../../config.php');

use booktool_importh5p\form\upload_form;
use booktool_importh5p\local\access;
use booktool_importh5p\local\importer;
use booktool_importh5p\local\package;
use booktool_importh5p\local\planner;
use booktool_importh5p\local\target;
use booktool_importh5p\output\report;

$id = required_param('id', PARAM_INT);
[$course, $cm] = get_course_and_cm_from_cmid($id, 'book');
require_login($course, false, $cm);
$context = context_module::instance($cm->id);
access::require_import($context);

$url = new moodle_url('/mod/book/tool/importh5p/index.php', ['id' => $cm->id]);
$PAGE->set_url($url);
$PAGE->set_title(get_string('importh5p', 'booktool_importh5p') . ': ' . format_string($cm->name));
$PAGE->set_heading($course->fullname);
$PAGE->activityheader->set_attrs(['hidecompletion' => true, 'description' => '']);
if (method_exists($PAGE, 'set_show_navigation_footer')) {
    $PAGE->set_show_navigation_footer(false);
}

$bankproblem = access::bank_problem(context_course::instance($course->id));
$form = new upload_form(null, [
    'bankproblem' => $bankproblem,
    'maxbytes' => get_user_max_upload_file_size($context, $CFG->maxbytes, $course->maxbytes),
]);
$form->set_data(['id' => $cm->id]);
if ($form->is_cancelled()) {
    redirect(new moodle_url('/mod/book/view.php', ['id' => $cm->id]));
}

$import = optional_param('import', false, PARAM_BOOL);
$data = null;
if ($import) {
    require_sesskey();
    $data = (object) [
        'package' => required_param('package', PARAM_INT),
        'storage' => required_param('storage', PARAM_ALPHA),
        'source' => required_param('source', PARAM_TEXT),
    ];
    if ($data->storage === target::BANK && $bankproblem) {
        throw new moodle_exception($bankproblem, 'booktool_importh5p', $url);
    }
} else {
    $data = $form->get_data();
}

$report = null;
$message = null;
if ($data) {
    core_php_time_limit::raise(600);
    raise_memory_limit(MEMORY_EXTRA);
    $files = get_file_storage()->get_area_files(
        context_user::instance($USER->id)->id,
        'user',
        'draft',
        $data->package,
        'id DESC',
        false,
    );
    try {
        if (!$files) {
            throw new moodle_exception('error:nofile', 'booktool_importh5p');
        }
        $path = make_request_directory() . '/package.zip';
        reset($files)->copy_content_to($path);
        $package = new package($path);
        $target = new target($cm->get_course_module_record(), $data->storage, $data->source);
        $plan = null;
        $paused = false;
        if ($import) {
            // Meanwhile the person can go on in other windows.
            \core\session\manager::write_close();
            // Web servers give up on long requests, often after a minute. So the page works in steps.
            $fingerprint = required_param('fingerprint', PARAM_ALPHANUM);
            $plan = (new importer($package, $target))->run($fingerprint, null, report::STEP);
            if ($plan?->ready()) {
                $paused = true;
                $plan = null;
            } else if ($plan) {
                $report = new report($plan);
            } else {
                $message = get_string('error:changed', 'booktool_importh5p');
            }
        }
        if (!$plan) {
            $plan = (new planner($package, $target))->plan();
            $report = new report($plan, [
                'id' => $cm->id,
                'import' => 1,
                'package' => $data->package,
                'storage' => $target->storage,
                'source' => $data->source,
                'fingerprint' => $plan->fingerprint,
                'sesskey' => sesskey(),
            ], $paused);
        }
    } catch (moodle_exception $e) {
        if ($e->module !== 'booktool_importh5p') {
            throw $e;
        }
        $message = $e->getMessage();
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('importh5p', 'booktool_importh5p'), 2);
if ($message !== null) {
    echo $OUTPUT->notification(s($message), \core\output\notification::NOTIFY_ERROR, false);
}
if ($report) {
    echo $OUTPUT->render_from_template('booktool_importh5p/report', $report->export_for_template($OUTPUT));
} else {
    echo html_writer::tag('p', get_string('intro', 'booktool_importh5p'));
    echo html_writer::tag('p', get_string('intro:large', 'booktool_importh5p', $cm->id));
    $form->display();
}
echo $OUTPUT->footer();
