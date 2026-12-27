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
 * Navigation of booktool_importh5p.
 *
 * @package    booktool_importh5p
 * @copyright  2027 ETH Zurich
 * @author     Nexterday {@link https://github.com/nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Adds the link to the import to the menu of a book.
 *
 * @param settings_navigation $settings the settings navigation
 * @param navigation_node $node the node of the book
 */
function booktool_importh5p_extend_settings_navigation(settings_navigation $settings, navigation_node $node) {
    $cm = $settings->get_page()->cm;
    if (!\booktool_importh5p\local\access::can_import($cm->context)) {
        return;
    }
    $url = new moodle_url('/mod/book/tool/importh5p/index.php', ['id' => $cm->id]);
    $node->add(get_string('importh5p', 'booktool_importh5p'), $url, navigation_node::TYPE_SETTING, null, 'importh5p');
}
