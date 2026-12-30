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
 * English texts of booktool_importh5p.
 *
 * @package    booktool_importh5p
 * @copyright  2027 ETH Zurich
 * @author     Nexterday {@link https://github.com/nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['back'] = 'Choose another file';
$string['bank:h5poff'] = 'H5P is switched off in the content bank. Store the files in the chapters instead.';
$string['bank:nopermission'] = 'You are not allowed to add H5P files to the content bank of this course. Store the files in the chapters instead.';
$string['bank:repositoryoff'] = 'The content bank repository is switched off, so chapters cannot refer to it. Store the files in the chapters instead.';
$string['chapter'] = 'Chapter';
$string['cli:badoption'] = 'Unknown value for --format or --storage.';
$string['cli:dryrun'] = 'This was a dry run, nothing has been changed. Add --execute to import.';
$string['cli:help'] = 'Imports exported H5P files into the chapters of books. Without --execute it is a dry run.

Options:
--cmid=ID          Course module id of the book, the number in its address
--package=PATH     ZIP file with the H5P files, full path
--source=ADDRESS   Address of the source book, optional
--books=PATH       CSV file for many books: cmid,package,source
--storage=WHERE    bank (default) or chapter
--user=USERNAME    Import with the rights of this user, default is the main administrator
--format=FORMAT    text (default), csv or json
--execute          Import. Without it nothing is changed
-h, --help         This help

Exit status: 0 all fine, 2 some places need attention, 1 an error occurred.

Example:
$ sudo -u www-data /usr/bin/php mod/book/tool/importh5p/cli/import.php --cmid=42 --package=/data/biology.zip';
$string['cli:nobooks'] = 'The list of books cannot be read or is empty.';
$string['cli:nopackage'] = 'The package cannot be read. Give the full path: {$a}';
$string['cli:nouser'] = 'There is no active user with this user name.';
$string['content'] = 'H5P';
$string['continue'] = 'Continue with the other {$a} H5P';
$string['detail:absent'] = 'Listed as {$a}, but not in the ZIP file.';
$string['detail:inbank'] = 'Already in the content bank, will be used again.';
$string['detail:types'] = 'Missing: {$a}.';
$string['dryrun'] = 'Start dry run';
$string['dryrun:title'] = 'Dry run: nothing has been changed';
$string['error:changed'] = 'The book or the settings have changed since the dry run. Nothing was imported. Please check the new dry run.';
$string['error:empty'] = 'There is no H5P file in the ZIP file.';
$string['error:locked'] = 'Another import into this book is running, perhaps one whose page was closed. Wait a few minutes and start the dry run again. It shows what is left.';
$string['error:manifest'] = 'The file manifest.json cannot be read. It has to be a list of entries with "id" and "file" or "url".';
$string['error:nofile'] = 'The file is no longer there. Please upload it again.';
$string['error:nozip'] = 'The ZIP file cannot be opened.';
$string['error:singlefile'] = 'This is a single H5P file. Please put the H5P files of the book into one ZIP file.';
$string['error:toomany'] = 'The ZIP file has more than {$a} H5P files. Please split it.';
$string['error:unreadablechapter'] = 'A chapter cannot be searched for H5P: {$a}';
$string['failed:changed'] = 'Somebody changed the chapter during the import. Start again to import the rest.';
$string['failed:refused'] = 'Moodle did not accept the file.';
$string['figure:done'] = 'Imported';
$string['figure:open'] = 'Need attention';
$string['figure:places'] = 'Places found';
$string['figure:ready'] = 'Can be imported';
$string['figure:unused'] = 'Files without a chapter';
$string['import'] = 'Import {$a} H5P';
$string['importh5p'] = 'Import H5P';
$string['importh5p:import'] = 'Import H5P into a book';
$string['intro'] = 'Puts exported H5P files back into the chapters of this book, where shortcodes or notices of the old site are left. The first step is a dry run and changes nothing.';
$string['intro:large'] = 'Good for single books. If an import is interrupted, start again with the same ZIP file: only what is left is imported. For many books, or a ZIP file that is too large to upload, an administrator can use the script cli/import.php on the server. The number of this book there is {$a}.';
$string['large'] = 'This is a large import. The page works in steps of about 20 seconds, and you go on with a button after each of them. On the server, an administrator can import everything in one go: cli/import.php with --cmid={$a}.';
$string['missingtypes'] = 'Content types that are not installed';
$string['missingtypes_desc'] = 'An administrator can install them under Site administration > H5P > Manage H5P content types. Then start the dry run again.';
$string['noplaces'] = 'No chapter of this book has a place where the source showed an H5P.';
$string['note:earlier'] = 'Imported earlier: {$a->files} H5P of this ZIP file in {$a->chapters} chapters. The last of these chapters: {$a->last}';
$string['note:next'] = 'The import goes on with the chapter: {$a}';
$string['nothingleft'] = 'Nothing is left to import. No chapter has a place that still waits for an H5P.';
$string['number'] = 'Number in the source';
$string['package'] = 'ZIP file with the H5P files';
$string['package_help'] = 'All H5P files of one source book in one ZIP file. Each file name ends with the number of the H5P in the source, for example <em>cell-structure-42.h5p</em>. This is how WordPress names its exports. If your files have other names, add a file manifest.json that lists the number and the name of each file.';
$string['paused'] = 'What was imported so far is saved. You can go on now, or later with the same ZIP file.';
$string['paused:title'] = 'Not finished yet';
$string['pluginname'] = 'H5P import for books';
$string['privacy:metadata'] = 'The H5P import does not store personal data. The files belong to the book and to the content bank.';
$string['problem:noh5p'] = 'The file has no valid H5P description.';
$string['problem:nozip'] = 'The file cannot be opened.';
$string['problem:toobig'] = 'The file is too large.';
$string['result:title'] = 'Import finished';
$string['source'] = 'Address of the source book';
$string['source_help'] = 'Optional, for example https://books.example.org/biology/. The numbers of H5P items start again in every source book. If a chapter shows H5P from several books, the address tells which of them this ZIP file belongs to.';
$string['state'] = 'Result';
$string['status:conflict'] = 'Several files with this number';
$string['status:disabled'] = 'Content type is switched off';
$string['status:done'] = 'Imported';
$string['status:failed'] = 'Not imported';
$string['status:foreign'] = 'From another source book';
$string['status:install'] = 'Ready, installs content types';
$string['status:invalid'] = 'File is damaged';
$string['status:needstype'] = 'Content type is missing';
$string['status:nofile'] = 'File is missing';
$string['status:noid'] = 'Number cannot be read';
$string['status:ready'] = 'Ready';
$string['storage'] = 'Store the files';
$string['storage:bank'] = 'In the content bank of the course';
$string['storage:chapter'] = 'In the chapters, one copy each';
$string['storage_help'] = 'With the content bank each file is stored once, and every chapter that shows it refers to it. A later change in the content bank appears in all these chapters. Copies in the chapters are independent of each other.';
$string['tobook'] = 'To the book';
$string['unused'] = 'Files that no chapter asks for';
$string['unused_desc'] = 'These files are not imported.';
$string['warning:filter'] = 'The filter "Display H5P" is off in this book. The H5P will only be visible once it is switched on.';
$string['warning:source'] = 'The embed codes come from {$a}. Check that the ZIP file belongs to this book.';
