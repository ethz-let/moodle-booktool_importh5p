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

use booktool_importh5p\local\package;

#[\PHPUnit\Framework\Attributes\CoversClass(\booktool_importh5p\local\package::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\booktool_importh5p\local\item::class)]
/**
 * Tests for reading the ZIP file.
 *
 * @package    booktool_importh5p
 * @copyright  2027 ETH Zurich
 * @author     Nexterday {@link https://github.com/nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \booktool_importh5p\local\package
 * @covers     \booktool_importh5p\local\item
 */
final class package_test extends \advanced_testcase {
    /**
     * Generator of the plugin.
     *
     * @return \booktool_importh5p_generator
     */
    private function generator(): \booktool_importh5p_generator {
        return $this->getDataGenerator()->get_plugin_generator('booktool_importh5p');
    }

    /**
     * Number and short name come from the file name.
     */
    public function test_names(): void {
        $h5p = $this->generator()->h5p('Parts of a cell & more');
        $package = new package($this->generator()->zip([
            'cell-structure-2-42.h5p' => $h5p,
            'folder/7.h5p' => $h5p,
            'no-number.H5P' => $h5p,
            '__MACOSX/._7.h5p' => 'x',
            'folder/._7.h5p' => 'x',
            'readme.txt' => 'x',
        ]));
        $this->assertSame(
            [[42, 'cell-structure-2'], [7, ''], [0, 'no-number']],
            array_map(fn($item): array => [$item->id, $item->slug], $package->items),
        );
        $item = $package->items[0];
        $this->assertSame('Parts of a cell & more', $item->title);
        $this->assertSame('H5P.Test 1.0', $item->type);
        $this->assertSame(sha1($h5p), $item->hash);
        $this->assertNull($item->problem);
        $this->assertSame('cell-structure-2-42.h5p', $item->filename());
        $this->assertSame('parts-of-a-cell-more-7.h5p', $package->items[1]->filename());
        $this->assertSame($h5p, file_get_contents($package->extract($item)));
    }

    /**
     * The answer of WordPress and an own list both work, and tell what is absent.
     */
    public function test_manifest(): void {
        $list = [
            ['id' => '42', 'url' => 'https://books.example.org/app/uploads/sites/3/h5p/exports/cells-9.h5p'],
            ['id' => 43, 'file' => 'other/Plain%20name.h5p'],
            ['id' => 44, 'url' => 'https://books.example.org/app/uploads/sites/3/h5p/exports/lost-44.h5p'],
        ];
        $h5p = $this->generator()->h5p('A');
        $package = new package($this->generator()->zip([
            'manifest.json' => "\xEF\xBB\xBF" . json_encode($list),
            'cells-9.h5p' => $h5p,
            'Plain name.h5p' => $h5p,
        ]));
        $this->assertSame([42, 43], array_column($package->items, 'id'));
        $this->assertSame([44 => 'lost-44.h5p'], $package->absent);
    }

    /**
     * Files that are no H5P are kept with a reason, so that the dry run can name them.
     */
    public function test_damaged_files(): void {
        $generator = $this->generator();
        $package = new package($generator->zip([
            '1.h5p' => 'no zip',
            '2.h5p' => file_get_contents($generator->zip(['a.txt' => 'x'])),
            '3.h5p' => file_get_contents($generator->zip(['h5p.json' => '{"title":', 'content/content.json' => '{}'])),
            '4.h5p' => $generator->h5p('x', 'H5P.<b>'),
        ]));
        $this->assertSame(
            ['problem:nozip', 'problem:noh5p', 'problem:noh5p', 'problem:noh5p'],
            array_column($package->items, 'problem'),
        );
    }

    /**
     * Packages that cannot be used stop with an explanation.
     *
     * @dataProvider unusable
     * @param array|null $files content of the ZIP file, null for a file that is no ZIP file
     * @param string $error key of the message
     */
    public function test_unusable(?array $files, string $error): void {
        $path = $files === null ? make_request_directory() . '/x.zip' : $this->generator()->zip($files);
        if ($files === null) {
            file_put_contents($path, 'x');
        }
        try {
            new package($path);
            $this->fail('No exception');
        } catch (\moodle_exception $e) {
            $this->assertSame($error, $e->errorcode);
        }
    }

    /**
     * Data for test_unusable.
     *
     * @return array[]
     */
    public static function unusable(): array {
        return [
            'no ZIP file' => [null, 'error:nozip'],
            'nothing in it' => [['a.txt' => 'x'], 'error:empty'],
            'a single H5P file' => [['h5p.json' => '{}', 'content/content.json' => '{}'], 'error:singlefile'],
            'broken list' => [['manifest.json' => '[', '1.h5p' => 'x'], 'error:manifest'],
            'list with a strange id' => [
                ['manifest.json' => '[{"id": "4 OR 1", "file": "1.h5p"}]', '1.h5p' => 'x'],
                'error:manifest',
            ],
            'list with a nested id' => [['manifest.json' => '[{"id": [1], "file": "1.h5p"}]', '1.h5p' => 'x'], 'error:manifest'],
        ];
    }
}
