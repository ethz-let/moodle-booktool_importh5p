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

namespace booktool_importh5p\output;

use booktool_importh5p\local\item;
use booktool_importh5p\local\place;
use booktool_importh5p\local\plan;
use booktool_importh5p\local\status;

/**
 * The dry run or the result, for the page and for the command line.
 *
 * @package    booktool_importh5p
 * @copyright  2027 ETH Zurich
 * @author     Nexterday {@link https://github.com/nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class report implements \renderable, \templatable {
    /**
     * Constructor.
     *
     * @param plan $plan what will be done, or was done
     * @param array $form hidden fields of the button that starts the import, empty after the import
     */
    public function __construct(
        /** @var plan what will be done, or was done */
        private readonly plan $plan,
        /** @var array hidden fields of the button that starts the import, empty after the import */
        private readonly array $form = [],
    ) {
    }

    /**
     * One row for each place, as plain text.
     *
     * @return array[]
     */
    public function rows(): array {
        $rows = [];
        foreach ($this->plan->places as $place) {
            $chapter = $this->plan->chapters[$place->chapterid];
            $rows[] = [
                'chapterid' => $place->chapterid,
                'chapter' => format_string($chapter->title, true, ['context' => $this->plan->target->context, 'escape' => false]),
                'h5p' => $place->marker->name(),
                'title' => $place->item->title ?? '',
                'type' => $place->item->type ?? '',
                'status' => $place->status->value,
                'label' => $place->status->label(),
                'detail' => self::detail($place),
            ];
        }
        return $rows;
    }

    /**
     * What to say beside the status.
     *
     * @param place $place place in a chapter
     * @return string
     */
    private static function detail(place $place): string {
        $texts = [];
        if ($place->detail !== '') {
            $texts[] = match ($place->status) {
                status::INSTALL, status::NEEDSTYPE => get_string('detail:types', 'booktool_importh5p', $place->detail),
                status::NOFILE => get_string('detail:absent', 'booktool_importh5p', $place->detail),
                default => $place->detail,
            };
        }
        if ($place->inbank && $place->status->usable()) {
            $texts[] = get_string('detail:inbank', 'booktool_importh5p');
        }
        return implode(' ', $texts);
    }

    /**
     * The numbers above the list.
     *
     * @return array[]
     */
    public function figures(): array {
        $figures = [
            ['name' => get_string('figure:places', 'booktool_importh5p'), 'value' => count($this->plan->places)],
        ];
        if ($this->form) {
            $figures[] = ['name' => get_string('figure:ready', 'booktool_importh5p'), 'value' => $this->plan->ready()];
        } else {
            $figures[] = ['name' => get_string('figure:done', 'booktool_importh5p'), 'value' => $this->plan->done()];
        }
        $figures[] = ['name' => get_string('figure:open', 'booktool_importh5p'), 'value' => $this->plan->open()];
        $figures[] = ['name' => get_string('figure:unused', 'booktool_importh5p'), 'value' => count($this->plan->unused)];
        return $figures;
    }

    /**
     * Files no chapter asks for, as text.
     *
     * @return string[]
     */
    public function unused(): array {
        return array_map(
            fn(item $item): string => $item->title === '' ? $item->path : "$item->path ($item->title)",
            $this->plan->unused,
        );
    }

    #[\Override]
    public function export_for_template(\renderer_base $output): array {
        $rows = [];
        $last = 0;
        foreach ($this->rows() as $row) {
            $status = status::from($row['status']);
            $row['first'] = $row['chapterid'] !== $last;
            $row['good'] = !$status->open();
            $row['url'] = (new \moodle_url('/mod/book/view.php', [
                'id' => $this->plan->target->cm->id,
                'chapterid' => $row['chapterid'],
            ]))->out(false);
            $last = $row['chapterid'];
            $rows[] = $row;
        }
        $fields = [];
        foreach ($this->form as $name => $value) {
            $fields[] = ['name' => $name, 'value' => $value];
        }
        return [
            'dryrun' => (bool) $this->form,
            'figures' => $this->figures(),
            'warnings' => $this->plan->warnings,
            'hasrows' => (bool) $rows,
            'rows' => $rows,
            'hastypes' => (bool) $this->plan->missingtypes,
            'types' => $this->plan->missingtypes,
            'hasunused' => (bool) $this->plan->unused,
            'unused' => $this->unused(),
            'action' => (new \moodle_url('/mod/book/tool/importh5p/index.php'))->out(false),
            'fields' => $fields,
            'canimport' => $this->form && $this->plan->ready(),
            'ready' => $this->plan->ready(),
            'backurl' => (new \moodle_url('/mod/book/tool/importh5p/index.php', ['id' => $this->plan->target->cm->id]))->out(false),
            'bookurl' => (new \moodle_url('/mod/book/view.php', ['id' => $this->plan->target->cm->id]))->out(false),
        ];
    }
}
