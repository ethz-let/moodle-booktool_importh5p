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
 * Imports H5P into one or many books from the command line.
 *
 * @package    booktool_importh5p
 * @copyright  2027 ETH Zurich
 * @author     Nexterday {@link https://github.com/nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);
// Messages for developers go to the error output, so that CSV and JSON stay readable for programs.
define('NO_DEBUG_DISPLAY', true);

require(__DIR__ . '/../../../../../config.php');
require_once($CFG->libdir . '/clilib.php');

use booktool_importh5p\local\access;
use booktool_importh5p\local\importer;
use booktool_importh5p\local\package;
use booktool_importh5p\local\planner;
use booktool_importh5p\local\target;
use booktool_importh5p\output\report;

[$options, $unrecognised] = cli_get_params([
    'help' => false,
    'cmid' => '',
    'package' => '',
    'source' => '',
    'books' => '',
    'storage' => target::BANK,
    'user' => '',
    'format' => 'text',
    'execute' => false,
], ['h' => 'help']);

if ($unrecognised) {
    cli_error(get_string('cliunknowoption', 'admin', implode(PHP_EOL . '  ', $unrecognised)));
}
if ($options['help'] || (!$options['books'] && !($options['cmid'] && $options['package']))) {
    echo get_string('cli:help', 'booktool_importh5p') . PHP_EOL;
    exit($options['help'] ? 0 : 1);
}
if (!in_array($options['format'], ['text', 'csv', 'json']) || !in_array($options['storage'], [target::BANK, target::CHAPTER])) {
    cli_error(get_string('cli:badoption', 'booktool_importh5p'));
}

$user = $options['user'] === '' ? get_admin() : core_user::get_user_by_username($options['user']);
if (!$user || $user->deleted || $user->suspended) {
    cli_error(get_string('cli:nouser', 'booktool_importh5p'));
}
\core\session\manager::set_user($user);

$books = [[$options['cmid'], $options['package'], $options['source']]];
if ($options['books']) {
    $books = [];
    $lines = is_readable($options['books']) ? file($options['books'], FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [];
    foreach ($lines as $number => $line) {
        $line = array_map('trim', str_getcsv(preg_replace('~^\xEF\xBB\xBF~', '', $line), ',', '"', ''));
        if ($number > 0 || ctype_digit($line[0])) {
            $books[] = array_pad($line, 3, '');
        }
    }
    if (!$books) {
        cli_error(get_string('cli:nobooks', 'booktool_importh5p'));
    }
}

// To the error output, so that a list written to a file stays clean.
$progress = $options['format'] !== 'text' ? null : function (int $done, int $all): void {
    fwrite(STDERR, "  $done / $all" . PHP_EOL);
};
$exit = 0;
$all = [];
foreach ($books as [$cmid, $path, $source]) {
    try {
        if (!str_starts_with($path, '/') || !is_readable($path) || !is_file($path)) {
            throw new moodle_exception('cli:nopackage', 'booktool_importh5p', '', $path);
        }
        $cm = get_coursemodule_from_id('book', (int) $cmid, 0, false, MUST_EXIST);
        $context = context_module::instance($cm->id);
        access::require_import($context);
        $problem = access::bank_problem(context_course::instance($cm->course));
        if ($options['storage'] === target::BANK && $problem) {
            throw new moodle_exception($problem, 'booktool_importh5p');
        }
        $package = new package($path);
        $target = new target($cm, $options['storage'], $source);
        $plan = (new planner($package, $target))->plan();
        if ($options['execute']) {
            $plan = (new importer($package, $target))->run($plan->fingerprint, $progress)
                ?? throw new moodle_exception('error:changed', 'booktool_importh5p');
        }
        $report = new report($plan, $options['execute'] ? [] : ['dryrun' => 1]);
        $exit = max($exit, $plan->open() ? 2 : 0);
        $book = [
            'cmid' => (int) $cm->id,
            'book' => $cm->name,
            'figures' => array_column($report->figures(), 'value', 'name'),
            'notes' => $report->notes(),
            'warnings' => $plan->warnings,
            'missingtypes' => $plan->missingtypes,
            'places' => $report->rows(),
            'unused' => $report->unused(),
        ];
    } catch (moodle_exception $e) {
        $exit = 1;
        $book = ['cmid' => (int) $cmid, 'error' => $e->getMessage()];
    }
    if ($options['format'] === 'text') {
        \booktool_importh5p\output\textreport::write($book);
    }
    $all[] = $book;
}

if ($options['format'] === 'json') {
    $flags = JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE;
    echo json_encode($all, $flags) . PHP_EOL;
} else if ($options['format'] === 'csv') {
    \booktool_importh5p\output\textreport::csv($all);
} else if (!$options['execute']) {
    cli_writeln(get_string('cli:dryrun', 'booktool_importh5p'));
}
exit($exit);
