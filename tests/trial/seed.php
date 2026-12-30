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
 * Creates the course, people, books and packages of the trial in docs/TEST_PLAN.md. For test sites only.
 *
 * Usage: php seed.php --out=/full/path --password=... [--chapters=40] [--photo=1700]
 *
 * @package    booktool_importh5p
 * @copyright  2027 ETH Zurich
 * @author     Nexterday {@link https://github.com/nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../../../../config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->libdir . '/filterlib.php');
require_once($CFG->libdir . '/testing/generator/lib.php');

[$options] = cli_get_params(['out' => '', 'password' => '', 'chapters' => 40, 'photo' => 1700]);
if (!str_starts_with($options['out'], '/') || $options['password'] === '') {
    cli_error('Usage: php seed.php --out=/full/path --password=... [--chapters=40] [--photo=1700]');
}
if (!$CFG->debugdeveloper) {
    cli_error('This script fills a site with test data. Switch on developer debugging on a test site first.');
}
$out = rtrim($options['out'], '/');
check_dir_exists($out);
raise_memory_limit(MEMORY_HUGE);
$CFG->noemailever = true;
$CFG->debug = DEBUG_NONE;
$CFG->debugdeveloper = false;
\core\session\manager::set_user(get_admin());
filter_set_global_state('displayh5p', TEXTFILTER_ON);

// The people: 2 teachers, 2 non-editing teachers and 45 students in 4 separate groups.
$generator = new testing_data_generator();
$run = date('mdHis');
$course = $generator->create_course(['fullname' => 'Biology A & B', 'shortname' => "BIO$run", 'groupmode' => SEPARATEGROUPS]);
$groups = [];
foreach (['Mon', 'Tue', 'Wed', 'Thu'] as $day) {
    $groups[] = $generator->create_group(['courseid' => $course->id, 'name' => "Lab $day"]);
}
$people = ['teacher' => ['editingteacher', 2], 'tutor' => ['teacher', 2], 'student' => ['student', 45]];
foreach ($people as $name => [$role, $count]) {
    for ($number = 1; $number <= $count; $number++) {
        $user = $generator->create_user([
            'username' => "$name$number-$run", 'password' => $options['password'],
            'firstname' => ucfirst($name), 'lastname' => "No $number",
        ]);
        $generator->enrol_user($user->id, $course->id, $role);
        groups_add_member($groups[$number % 4], $user);
    }
}

// The package: 110 files made from the H5P files Moodle has for its own tests, every 25th with a large photo, and 4 faults.
$types = [
    'filltheblanks', 'multiple-choice-2-6', 'drag', 'basic_essay', 'find-the-words', 'ipsums', 'guess-the-answer', 'greeting-card',
];
$titles = [
    1 => 'p<0.05 & "n"', 2 => '<b>Ann</b>', 3 => '=SUM(1;2)', 4 => 'Zellatmung – Übung für Anfänger', 5 => '細胞の構造',
    6 => str_repeat('A very long exercise title ', 8),
];
// Noise compresses badly, so 1700 pixels make about 6 MB.
$side = (int) $options['photo'];
$pixels = random_bytes($side * $side * 3 + $side * ($side % 4));
$header = 'BM' . pack('VvvV', 54 + strlen($pixels), 0, 0, 54)
    . pack('VVVvvVVVVVV', 40, $side, $side, 1, 24, 0, strlen($pixels), 2835, 2835, 0, 0);
ob_start();
imagejpeg(imagecreatefromstring($header . $pixels), null, 100);
$photo = ob_get_clean();

$fixtures = "$CFG->dirroot/h5p/tests/fixtures";
$h5p = function (int $id, string $title, string $type, bool $large) use ($fixtures, $photo): string {
    $path = make_request_directory() . '/one.h5p';
    copy("$fixtures/$type.h5p", $path);
    $zip = new ZipArchive();
    $zip->open($path);
    $zip->addFromString('h5p.json', json_encode(['title' => $title] + json_decode($zip->getFromName('h5p.json'), true)));
    // Without a difference in the content all files of a type would be the same.
    $content = json_decode($zip->getFromName('content/content.json'), true) + ['trial' => $id];
    $zip->addFromString('content/content.json', json_encode($content));
    if ($large) {
        $zip->addFromString('content/images/photo.jpg', $photo);
    }
    $zip->close();
    return file_get_contents($path);
};
$package = new ZipArchive();
$package->open("$out/trial.zip", ZipArchive::CREATE | ZipArchive::OVERWRITE);
$slugs = [];
for ($id = 1; $id <= 110; $id++) {
    $type = $types[$id % 8];
    $title = $titles[$id] ?? "Exercise $id: $type";
    $slugs[$id] = trim(preg_replace('~[^a-z0-9]+~', '-', strtolower($title)), '-') ?: 'untitled';
    $package->addFromString("exports/$slugs[$id]-$id.h5p", $h5p($id, $title, $type, $id % 25 === 0));
}
$package->addFromString('exports/other-108.h5p', $h5p(1080, 'Another 108', 'ipsums', false));
$package->addFromString('exports/damaged-111.h5p', 'This is not a ZIP file.');
$package->addFromString('exports/no-description-112.h5p', file_get_contents("$fixtures/no-json-file.h5p"));
$package->close();

// The books: 3 places in every chapter, in all forms that WordPress and Pressbooks leave behind. Number 113 has no file.
$site = 'https://books.example.org/biology';
$forms = [
    fn(int $id): string => "<p>[h5p id=\"$id\"]</p>",
    fn(int $id): string => "<p>Practise here: [h5p id=&#8221;$id&#8243;] and go on.</p>",
    fn(int $id): string => "<p><iframe src=\"$site/wp-admin/admin-ajax.php?action=h5p_embed&amp;id=$id\" width=\"958\">"
        . "</iframe><script src=\"$site/wp-content/plugins/h5p/h5p-php-library/js/h5p-resizer.js\"></script></p>",
    fn(int $id): string => "<div class=\"h5p-iframe-wrapper\"><iframe id=\"h5p-iframe-$id\" class=\"h5p-iframe\" "
        . "data-content-id=\"$id\" src=\"about:blank\"></iframe></div>",
    fn(int $id): string => "<div class=\"textbox interactive-content interactive-content--h5p\"><p>An interactive H5P "
        . "element has been excluded from this version of the text. "
        . "<a href=\"$site/chapter/part-$id/#h5p-$id\">View it online</a></p></div>",
    fn(int $id): string => "<p>[h5p slug=\"$slugs[$id]\"]</p>",
];
$names = [3 => '<b>Ann</b>', 7 => 'Ann & Bob "quoted"', 9 => '=1+1'];
$text = '<p>' . str_repeat('The cell is the basic unit of life, and its parts work together. ', 25) . '</p>';
foreach (['Cells & tissues, content bank', 'Cells & tissues, copies', 'Cells & tissues, browser'] as $name) {
    $book = $generator->create_module('book', ['course' => $course->id, 'name' => $name]);
    $place = 0;
    for ($chapter = 1; $chapter <= $options['chapters']; $chapter++) {
        $content = $text;
        for ($count = 0; $count < 3; $count++) {
            $id = $place++ % 113 + 1;
            $form = $id % 6 === 5 && ($id < 7 || $id > 107) ? 0 : $id % 6;
            $content .= $forms[$form]($id) . $text;
        }
        $generator->get_plugin_generator('mod_book')->create_chapter([
            'bookid' => $book->id, 'title' => $names[$chapter] ?? "Chapter $chapter", 'content' => $content,
            'pagenum' => $chapter, 'hidden' => (int) ($chapter === (int) $options['chapters']),
        ]);
    }
    cli_writeln("$name: --cmid=$book->cmid");
}
cli_writeln("Package: $out/trial.zip, " . display_size(filesize("$out/trial.zip")));
cli_writeln("People: teacher1-$run, tutor1-$run, student1-$run to student45-$run");
