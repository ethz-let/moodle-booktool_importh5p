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
 * A class opens one chapter and its H5P at the same moment. Part of the trial in docs/TEST_PLAN.md, for test sites only.
 *
 * Usage: php class.php --cmid=... --chapter=25 --people=student%d-... --password=... [--count=45]
 *
 * @package    booktool_importh5p
 * @copyright  2027 ETH Zurich
 * @author     Nexterday {@link https://github.com/nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../../../../config.php');
require_once($CFG->libdir . '/clilib.php');

[$options] = cli_get_params(['cmid' => '', 'chapter' => 1, 'people' => '', 'password' => '', 'count' => 45]);
if (!$options['cmid'] || !str_contains($options['people'], '%d') || $options['password'] === '') {
    cli_error('Usage: php class.php --cmid=... --chapter=25 --people=student%d-... --password=... [--count=45]');
}
$cm = get_coursemodule_from_id('book', (int) $options['cmid'], 0, false, MUST_EXIST);
$chapterid = $DB->get_field('book_chapters', 'id', ['bookid' => $cm->instance, 'pagenum' => (int) $options['chapter']], MUST_EXIST);

/**
 * Sends requests at the same time.
 *
 * @param array[] $requests cookie file, address and data to post for each request
 * @return array[] status, text and seconds for each request
 */
function booktool_importh5p_trial_send(array $requests): array {
    $multi = curl_multi_init();
    $handles = [];
    foreach ($requests as $key => [$cookies, $url, $post]) {
        $handles[$key] = curl_init($url);
        curl_setopt_array($handles[$key], [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_TIMEOUT => 120,
            CURLOPT_COOKIEFILE => $cookies, CURLOPT_COOKIEJAR => $cookies,
        ] + ($post ? [CURLOPT_POSTFIELDS => $post] : []));
        curl_multi_add_handle($multi, $handles[$key]);
    }
    do {
        curl_multi_exec($multi, $running);
        curl_multi_select($multi, 0.1);
    } while ($running);
    $answers = [];
    foreach ($handles as $key => $handle) {
        $answers[$key] = [
            curl_getinfo($handle, CURLINFO_HTTP_CODE), curl_multi_getcontent($handle), curl_getinfo($handle, CURLINFO_TOTAL_TIME),
        ];
        curl_multi_remove_handle($multi, $handle);
    }
    return $answers;
}

/**
 * Prints how many answers contain what they should.
 *
 * @param string $name what was asked for
 * @param array[] $answers answers
 * @param string $needle text of a good answer
 */
function booktool_importh5p_trial_print(string $name, array $answers, string $needle): void {
    $good = count(array_filter($answers, fn(array $answer): bool => $answer[0] === 200 && str_contains($answer[1], $needle)));
    $times = array_column($answers, 2);
    sort($times);
    $median = $times[intdiv(count($times), 2)] ?? 0;
    cli_writeln(sprintf('%s: %d of %d good, median %.1f s, slowest %.1f s', $name, $good, count($answers), $median, end($times)));
}

$login = "$CFG->wwwroot/login/index.php";
$folder = make_request_directory();
$people = range(1, (int) $options['count']);
foreach (array_chunk($people, 15) as $part) {
    $forms = booktool_importh5p_trial_send(array_combine($part, array_map(fn($n) => ["$folder/$n", $login, null], $part)));
    foreach ($forms as $number => $form) {
        preg_match('~name="logintoken" value="(\w+)"~', $form[1], $token);
        $data = ['username' => sprintf($options['people'], $number), 'password' => $options['password'], 'logintoken' => $token[1]];
        $forms[$number] = ["$folder/$number", $login, $data];
    }
    booktool_importh5p_trial_send($forms);
}
$url = "$CFG->wwwroot/mod/book/view.php?id=$cm->id&chapterid=$chapterid";
$pages = booktool_importh5p_trial_send(array_combine($people, array_map(fn($n) => ["$folder/$n", $url, null], $people)));
booktool_importh5p_trial_print('Chapter', $pages, 'h5p-iframe');
$frames = [];
foreach ($pages as $number => $page) {
    preg_match_all('~<iframe src="([^"]*h5p/embed\.php[^"]*)"~', $page[1], $found);
    foreach ($found[1] as $frame) {
        $frames[] = ["$folder/$number", html_entity_decode($frame), null];
    }
}
booktool_importh5p_trial_print('H5P', booktool_importh5p_trial_send($frames), 'H5PIntegration');
