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
 * Daily task that refreshes the stored GuardLMS SDK configuration.
 *
 * @package    local_guardlms
 * @copyright  2026 Luuk Verhoeven, ldesignmedia.nl <info@ldesignmedia.nl>
 * @author     Hamza Tamyachte
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_guardlms\task;

use core\task\scheduled_task;

/**
 * Refresh dashboard settings independently of inventory delivery and admin visits.
 *
 * @package local_guardlms
 * @copyright 2026 Ldesign Media
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class refresh_monitoring extends scheduled_task {
    /**
     * Return the scheduled task name.
     *
     * @return string
     */
    public function get_name(): string {
        return get_string('task:refreshmonitoring', 'local_guardlms');
    }

    /**
     * Share the connection guard and failure handling with manual refreshes.
     */
    public function execute(): void {
        (new refresh_sdk_config())->execute();
    }
}
