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
 * Test data for booktool_importh5p.
 *
 * @package    booktool_importh5p
 * @copyright  2027 ETH Zurich
 * @author     Nexterday {@link https://github.com/nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Builds books, H5P files and packages.
 *
 * @package    booktool_importh5p
 * @copyright  2027 ETH Zurich
 * @author     Nexterday {@link https://github.com/nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class booktool_importh5p_generator extends component_generator_base {
    /**
     * Creates a book.
     *
     * @param stdClass $course course
     * @param string[] $chapters text of each chapter
     * @return stdClass course module
     */
    public function book(stdClass $course, array $chapters): stdClass {
        $book = $this->datagenerator->create_module('book', ['course' => $course->id]);
        foreach ($chapters as $number => $content) {
            $this->datagenerator->get_plugin_generator('mod_book')->create_chapter([
                'bookid' => $book->id,
                'title' => 'Chapter ' . ($number + 1),
                'content' => $content,
                'pagenum' => $number + 1,
            ]);
        }
        return get_coursemodule_from_instance('book', $book->id, $course->id, false, MUST_EXIST);
    }

    /**
     * Writes a ZIP file.
     *
     * @param string[] $files content by name
     * @return string path
     */
    public function zip(array $files): string {
        $path = make_request_directory() . '/package.zip';
        $zip = new ZipArchive();
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        foreach ($files as $name => $content) {
            $zip->addFromString($name, $content);
            // The same content gives the same file, whatever the time.
            $zip->setMtimeName($name, 1700000000);
        }
        $zip->close();
        return $path;
    }

    /**
     * Builds a small but complete H5P file with its own content type.
     *
     * @param string $title title
     * @param string $type name of the content type
     * @param string[] $more further files by name
     * @return string content of the file
     */
    public function h5p(string $title, string $type = 'H5P.Test', array $more = []): string {
        $library = [
            'title' => 'Test', 'machineName' => $type, 'majorVersion' => 1, 'minorVersion' => 0, 'patchVersion' => 0,
            'runnable' => 1, 'author' => 'Test', 'license' => 'MIT', 'preloadedJs' => [['path' => 'test.js']],
        ];
        $about = [
            'title' => $title, 'language' => 'und', 'mainLibrary' => $type, 'embedTypes' => ['div'], 'license' => 'U',
            'preloadedDependencies' => [['machineName' => $type, 'majorVersion' => 1, 'minorVersion' => 0]],
        ];
        $semantics = [['name' => 'text', 'type' => 'text', 'label' => 'Text']];
        $folder = "$type-1.0";
        $path = $this->zip([
            'h5p.json' => json_encode($about),
            'content/content.json' => json_encode(['text' => $title]),
            "$folder/library.json" => json_encode($library),
            "$folder/semantics.json" => json_encode($semantics),
            "$folder/test.js" => "H5P = window.H5P || {};\nH5P.Test = function (params) {\n"
                . "    this.attach = function (container) {\n        container.text('Shown: ' + params.text);\n    };\n};\n",
        ] + $more);
        return file_get_contents($path);
    }

    /**
     * Installs a content type, as an administrator does.
     *
     * @param string $type name of the content type
     */
    public function install_type(string $type): void {
        \core_h5p\local\library\autoloader::register();
        // A file without an owner belongs to the system.
        $file = get_file_storage()->create_file_from_string([
            'contextid' => context_system::instance()->id, 'component' => 'booktool_importh5p', 'filearea' => 'test',
            'itemid' => 0, 'filepath' => '/', 'filename' => 'type.h5p',
        ], $this->h5p('Type', $type));
        \core_h5p\helper::save_h5p(new \core_h5p\factory(), $file, new stdClass(), false, true);
        get_file_storage()->delete_area_files(context_system::instance()->id, 'booktool_importh5p', 'test');
    }
}
