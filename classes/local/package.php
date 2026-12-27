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
 * The ZIP file with the exported H5P files.
 *
 * @package    booktool_importh5p
 * @copyright  2027 ETH Zurich
 * @author     Nexterday {@link https://github.com/nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class package {
    /** @var int most H5P files in one package */
    public const MAXITEMS = 2000;
    /** @var int largest H5P file, unpacked from the package */
    public const MAXBYTES = 2 * 1024 * 1024 * 1024;
    /** @var int largest list or description that is read into memory */
    private const MAXTEXT = 4 * 1024 * 1024;

    /** @var item[] all H5P files */
    public readonly array $items;
    /** @var string[] files the list names although they are not in the package, by id */
    public readonly array $absent;
    /** @var string hash of the package */
    public readonly string $hash;

    /**
     * Reads the package. Nothing is stored in Moodle.
     *
     * @param string $path file on this server
     */
    public function __construct(
        /** @var string file on this server */
        private readonly string $path,
    ) {
        $this->hash = sha1_file($path);
        $zip = self::open($path);
        try {
            if ($zip->locateName('h5p.json') !== false && $zip->locateName('content/content.json') !== false) {
                throw new \moodle_exception('error:singlefile', 'booktool_importh5p');
            }
            [$listed, $absent] = $this->read_list($zip);
            $items = [];
            foreach (self::files($zip) as $index => $name) {
                $items[] = $this->inspect($zip, self::identify($index, $name, $listed));
                if (count($items) > self::MAXITEMS) {
                    throw new \moodle_exception('error:toomany', 'booktool_importh5p', '', self::MAXITEMS);
                }
            }
        } finally {
            $zip->close();
        }
        if (!$items) {
            throw new \moodle_exception('error:empty', 'booktool_importh5p');
        }
        $this->items = $items;
        $this->absent = $absent;
    }

    /**
     * Unpacks one H5P file into a folder that Moodle deletes at the end of the request.
     *
     * @param item $item file of this package
     * @return string path
     */
    public function extract(item $item): string {
        $zip = self::open($this->path);
        try {
            return self::unpack($zip, $item->index);
        } finally {
            $zip->close();
        }
    }

    /**
     * Opens a ZIP file.
     *
     * @param string $path file on this server
     * @return \ZipArchive
     */
    private static function open(string $path): \ZipArchive {
        $zip = new \ZipArchive();
        if ($zip->open($path, \ZipArchive::RDONLY) !== true) {
            throw new \moodle_exception('error:nozip', 'booktool_importh5p');
        }
        return $zip;
    }

    /**
     * The H5P files, without the shadow files of macOS.
     *
     * @param \ZipArchive $zip open package
     * @return string[] path by position
     */
    private static function files(\ZipArchive $zip): array {
        $files = [];
        for ($index = 0; $index < $zip->numFiles; $index++) {
            $name = fix_utf8((string) $zip->getNameIndex($index));
            $hidden = str_starts_with(basename($name), '.') || str_starts_with($name, '__MACOSX/');
            if (!$hidden && preg_match('~\.h5p$~i', $name)) {
                $files[$index] = $name;
            }
        }
        return $files;
    }

    /**
     * Reads manifest.json: either the answer of the address h5p/v1/all of WordPress or a list of id and file.
     *
     * @param \ZipArchive $zip open package
     * @return array ids by lower case file name, and absent files by id
     */
    private function read_list(\ZipArchive $zip): array {
        $index = $zip->locateName('manifest.json', \ZipArchive::FL_NODIR);
        if ($index === false) {
            return [[], []];
        }
        $list = json_decode(self::text($zip, $index) ?? '', true, 16);
        if (!is_array($list) || !array_is_list($list)) {
            throw new \moodle_exception('error:manifest', 'booktool_importh5p');
        }
        $present = array_map(fn(string $name): string => \core_text::strtolower(basename($name)), self::files($zip));
        $listed = [];
        $absent = [];
        foreach ($list as $entry) {
            $file = is_array($entry) ? ($entry['file'] ?? $entry['url'] ?? null) : null;
            $id = is_array($entry) ? ($entry['id'] ?? null) : null;
            if (!is_string($file) || !is_scalar($id) || !ctype_digit((string) $id) || strlen((string) $id) > 18) {
                throw new \moodle_exception('error:manifest', 'booktool_importh5p');
            }
            $file = basename(rawurldecode((string) parse_url($file, PHP_URL_PATH)));
            $key = \core_text::strtolower($file);
            $listed[$key] = (int) $id;
            if (!in_array($key, $present, true)) {
                $absent[(int) $id] = clean_param($file, PARAM_FILE);
            }
        }
        return [$listed, $absent];
    }

    /**
     * Works out the id of a file: from the list, or from its name, since WordPress writes "short-name-42.h5p".
     *
     * @param int $index position in the package
     * @param string $path path in the package
     * @param int[] $listed ids by lower case file name
     * @return item
     */
    private static function identify(int $index, string $path, array $listed): item {
        $name = preg_replace('~\.h5p$~i', '', basename($path));
        preg_match('~^(?:(.*)-)?(\d{1,18})$~s', $name, $match);
        $id = $listed[\core_text::strtolower(basename($path))] ?? (int) ($match[2] ?? 0);
        $slug = $match ? $match[1] : $name;
        return new item($index, $path, $id, $slug);
    }

    /**
     * Looks into an H5P file and notes what it is and what it needs.
     *
     * @param \ZipArchive $zip open package
     * @param item $item file to look into
     * @return item the same file
     */
    private function inspect(\ZipArchive $zip, item $item): item {
        $size = $zip->statIndex($item->index)['size'] ?? 0;
        if ($size > self::MAXBYTES) {
            $item->problem = 'problem:toobig';
            return $item;
        }
        $path = self::unpack($zip, $item->index);
        $item->hash = sha1_file($path);
        $inner = new \ZipArchive();
        if ($inner->open($path, \ZipArchive::RDONLY) !== true) {
            $item->problem = 'problem:nozip';
            @unlink($path);
            return $item;
        }
        $index = $inner->locateName('h5p.json');
        $about = $index === false ? null : json_decode(self::text($inner, $index) ?? '', true, 32);
        $hascontent = $inner->locateName('content/content.json') !== false;
        $inner->close();
        @unlink($path);
        if (!is_array($about) || !$hascontent) {
            $item->problem = 'problem:noh5p';
            return $item;
        }
        $title = is_string($about['title'] ?? null) ? $about['title'] : '';
        $item->title = \core_text::substr(trim(html_entity_decode(fix_utf8($title), ENT_QUOTES | ENT_HTML5)), 0, 250);
        $main = is_string($about['mainLibrary'] ?? null) ? $about['mainLibrary'] : '';
        foreach (is_array($about['preloadedDependencies'] ?? null) ? $about['preloadedDependencies'] : [] as $library) {
            $name = $library['machineName'] ?? null;
            if (!is_string($name) || !preg_match('~^[\w.\-]{1,255}$~', $name)) {
                $item->problem = 'problem:noh5p';
                return $item;
            }
            $full = $name . ' ' . (int) ($library['majorVersion'] ?? 0) . '.' . (int) ($library['minorVersion'] ?? 0);
            $item->needs[] = $full;
            if ($name === $main) {
                $item->type = $full;
            }
        }
        if ($item->type === '') {
            $item->problem = 'problem:noh5p';
        }
        return $item;
    }

    /**
     * Reads a short text file of a ZIP file.
     *
     * @param \ZipArchive $zip open file
     * @param int $index position
     * @return string|null null when it is too long
     */
    private static function text(\ZipArchive $zip, int $index): ?string {
        $text = $zip->getFromIndex($index, self::MAXTEXT + 1);
        if ($text === false || strlen($text) > self::MAXTEXT) {
            return null;
        }
        return preg_replace('~^\xEF\xBB\xBF~', '', $text);
    }

    /**
     * Unpacks one file and counts while writing, because the size in a ZIP file can be wrong.
     *
     * @param \ZipArchive $zip open package
     * @param int $index position
     * @return string path
     */
    private static function unpack(\ZipArchive $zip, int $index): string {
        $from = $zip->getStream($zip->getNameIndex($index));
        $path = make_request_directory() . '/' . $index . '.h5p';
        $to = fopen($path, 'wb');
        $copied = $from ? stream_copy_to_stream($from, $to, self::MAXBYTES + 1) : false;
        fclose($to);
        if ($from) {
            fclose($from);
        }
        if ($copied === false || $copied > self::MAXBYTES) {
            @unlink($path);
            throw new \moodle_exception('error:nozip', 'booktool_importh5p');
        }
        return $path;
    }
}
