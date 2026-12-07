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
 * Aggregate LTI configuration reported in the authenticated site inventory.
 *
 * @package    local_guardlms
 * @copyright  2026 Ldesign Media
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_guardlms\local;

/**
 * Reads tool settings without reading launch data, user records or credentials.
 */
final class lti_report {
    /**
     * Collect proxy queue size and explicit always-share settings for configured non-proxy tool types.
     *
     * @return array Version, status, timestamp and measured counts.
     */
    public static function collect(): array {
        global $CFG, $DB;

        $header = ['version' => 1, 'observed_at' => time()];
        $library = $CFG->dirroot . '/mod/lti/locallib.php';
        try {
            if (!is_readable($library) || !get_config('mod_lti', 'version')) {
                return $header + ['status' => 'unsupported'];
            }
            require_once($library);

            $comparison = $DB->sql_compare_text('c.value');
            $sql = "SELECT c.name, COUNT(DISTINCT t.id)
                      FROM {lti_types} t
                      JOIN {lti_types_config} c ON c.typeid = t.id
                     WHERE t.state = :configured AND (t.toolproxyid IS NULL OR t.toolproxyid = 0)
                       AND c.name IN (:namefield, :emailfield) AND $comparison = :always
                  GROUP BY c.name";
            $counts = $DB->get_records_sql_menu($sql, [
                'configured' => LTI_TOOL_STATE_CONFIGURED,
                'namefield' => 'sendname',
                'emailfield' => 'sendemailaddr',
                'always' => (string)LTI_SETTING_ALWAYS,
            ]);

            return $header + [
                'status' => 'observed',
                'pending_tool_proxies' => $DB->count_records('lti_tool_proxies', ['state' => LTI_TOOL_PROXY_STATE_PENDING]),
                'name_always_tools' => (int)($counts['sendname'] ?? 0),
                'email_always_tools' => (int)($counts['sendemailaddr'] ?? 0),
            ];
        } catch (\Throwable $e) {
            // Database errors can include SQL or configuration. Omit counts on failure.
            return $header + ['status' => 'failed'];
        }
    }
}
