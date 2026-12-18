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
 * Admin settings for local_guardlms.
 *
 * @package    local_guardlms
 * @copyright  2026 Luuk Verhoeven, ldesignmedia.nl <info@ldesignmedia.nl>
 * @author     Hamza Tamyachte
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    // Cache the webserver software while we are in a web request. The daily task
    // runs under CLI cron where this superglobal is empty, so it is read back
    // from plugin config there.
    if (!empty($_SERVER['SERVER_SOFTWARE'])) {
        $software = $_SERVER['SERVER_SOFTWARE'];
        if (get_config('local_guardlms', 'webserver') !== $software) {
            set_config('webserver', $software, 'local_guardlms');
        }
    }

    $settings = new admin_settingpage('local_guardlms', get_string('pluginname', 'local_guardlms'));
    $ADMIN->add('localplugins', $settings);

    if ($ADMIN->fulltree) {
        // Advanced mode is deliberately URL only, so an end user never sees the
        // connection internals: /admin/settings.php?section=local_guardlms&mode=advanced.
        // The settings form posts back to a URL without the mode parameter, so the
        // marker setting added below re-flags advanced mode on the save request.
        $advanced = optional_param('mode', '', PARAM_ALPHA) === 'advanced'
            || optional_param('guardlmsadv', 0, PARAM_BOOL);

        $connected = \local_guardlms\local\connect_manager::is_connected();
        // Holding a key is not the same as having a working connection. Once
        // GuardLMS has refused that key, "Connected" is the single most
        // misleading thing this page can say, so the refused state wins.
        $rejected = $connected && \local_guardlms\local\connect_manager::is_auth_rejected();
        // Legacy/manual keys can push without the connectedat metadata.
        $urlmismatch = trim((string) get_config('local_guardlms', 'apikey')) !== ''
            ? \local_guardlms\local\connect_manager::site_url_mismatch() : null;

        // The buttons trigger the endpoints directly; connect.php is a bare
        // redirect and disconnect.php a bare action. The status and both buttons
        // live on this page.
        $connecturl = new moodle_url('/local/guardlms/connect.php', ['sesskey' => sesskey()]);
        $disconnecturl = new moodle_url('/local/guardlms/disconnect.php', ['sesskey' => sesskey()]);

        // Use the same shield mark as the GuardLMS dashboard, bundled locally.
        // The full wwwroot supports subdirectory installs. The adjacent name
        // labels the heading, so the image is decorative for screen readers.
        $logo = html_writer::img(
            $CFG->wwwroot . '/local/guardlms/pix/logo.svg',
            '',
            ['class' => 'local-guardlms-logo']
        );

        // Account creation is separate from connect so an admin can finish
        // signing up before starting the short-lived connection handshake.
        $baseurl = \local_guardlms\local\config::baseurl();
        $onboardingstate = $rejected ? 'rejected' : ($connected ? 'connected' : 'new');
        $onboarding = html_writer::tag(
            'h3',
            get_string('onboarding:title' . $onboardingstate, 'local_guardlms'),
            ['id' => 'local-guardlms-onboarding-title']
        );
        $onboarding .= html_writer::tag(
            'p',
            get_string('onboarding:description' . $onboardingstate, 'local_guardlms'),
            ['class' => 'local-guardlms-onboarding-description']
        );
        if (!$connected) {
            $steps = '';
            foreach (['account', 'connect', 'review'] as $step) {
                $steps .= html_writer::tag(
                    'li',
                    html_writer::tag('strong', get_string('onboarding:step' . $step, 'local_guardlms')) .
                    html_writer::span(get_string('onboarding:step' . $step . 'description', 'local_guardlms'))
                );
            }
            $onboarding .= html_writer::tag('ol', $steps, ['class' => 'local-guardlms-onboarding-steps']);
        }

        $linkattributes = [
            'target' => '_blank',
            'rel' => 'noopener noreferrer',
            'aria-describedby' => 'local-guardlms-onboarding-linkhint',
        ];
        $externalicon = html_writer::span(' ↗', '', ['aria-hidden' => 'true']);
        $onboardinglinks = '';
        if (!$connected) {
            $onboardinglinks .= html_writer::link(
                new moodle_url($baseurl . '/register'),
                get_string('onboarding:createaccount', 'local_guardlms') . $externalicon,
                $linkattributes + ['class' => 'btn local-guardlms-onboarding-primary']
            );
        }
        $onboardinglinks .= html_writer::link(
            new moodle_url($baseurl . '/'),
            get_string('onboarding:opendashboard', 'local_guardlms') . $externalicon,
            $linkattributes + ['class' => 'btn ' . ($connected
                ? 'local-guardlms-onboarding-primary' : 'local-guardlms-onboarding-secondary')]
        );
        $onboarding .= html_writer::div($onboardinglinks, 'local-guardlms-onboarding-actions');
        $onboarding .= html_writer::tag(
            'p',
            get_string('onboarding:newtabhint', 'local_guardlms'),
            ['class' => 'local-guardlms-onboarding-hint', 'id' => 'local-guardlms-onboarding-linkhint']
        );
        $onboarding = html_writer::tag('section', $onboarding, [
            'class' => 'local-guardlms-onboarding',
            'aria-labelledby' => 'local-guardlms-onboarding-title',
        ]);

        // One status line: green when connected, amber when GuardLMS refuses
        // the key, red when there is no connection. The WordPress plugin
        // renders the same block, so both plugins look the same.
        if ($rejected) {
            $statustext = get_string('connect:statusrejected', 'local_guardlms');
            $statusclass = 'local-guardlms-badge-rejected';
        } else if ($urlmismatch !== null) {
            $statustext = get_string('connect:statusurlmismatch', 'local_guardlms');
            $statusclass = 'local-guardlms-badge-rejected';
        } else if ($connected) {
            $statustext = get_string('connect:statusconnected', 'local_guardlms');
            $statusclass = 'local-guardlms-badge-connected';
        } else {
            $statustext = get_string('connect:statusdisconnected', 'local_guardlms');
            $statusclass = 'local-guardlms-badge-disconnected';
        }

        $status = html_writer::div(
            html_writer::span(get_string('connect:statuslabel', 'local_guardlms')) . ' ' .
            html_writer::span($statustext, 'local-guardlms-badge ' . $statusclass),
            'local-guardlms-status'
        );

        if ($rejected) {
            $explain = html_writer::tag('p', get_string('connect:rejectedexplain', 'local_guardlms'));

            $rejectedat = \local_guardlms\local\connect_manager::auth_rejected_at();
            if ($rejectedat) {
                $explain .= html_writer::tag(
                    'p',
                    get_string('connect:rejectedsince', 'local_guardlms', userdate($rejectedat))
                );
            }

            $status .= html_writer::div($explain, 'alert alert-danger');
        }

        if ($urlmismatch !== null) {
            $explain = html_writer::tag('p', get_string('error:siteurlmismatch', 'local_guardlms', (object) [
                'expected_siteurl' => s($urlmismatch['expected_siteurl']),
                'received_siteurl' => s($urlmismatch['received_siteurl']),
            ]));
            $explain .= html_writer::tag('p', get_string(
                'connect:urlmismatchat',
                'local_guardlms',
                userdate((int) $urlmismatch['time'])
            ));
            $explain .= html_writer::link(
                new moodle_url('/admin/settings.php', ['section' => 'local_guardlms', 'mode' => 'advanced']),
                get_string('settings:advancedheading', 'local_guardlms')
            );
            $status .= html_writer::div($explain, 'alert alert-warning');
        }

        $details = [];
        if ($connected) {
            $connectedat = (int) get_config('local_guardlms', 'connectedat');
            if ($connectedat) {
                $details[] = get_string('connect:connectedat', 'local_guardlms', userdate($connectedat));
            }
            $keyexpiresat = (int) get_config('local_guardlms', 'keyexpiresat');
            if ($keyexpiresat) {
                $details[] = get_string('connect:keyexpires', 'local_guardlms', userdate($keyexpiresat));
            }
            $lastpush = (int) get_config('local_guardlms', 'lastpush');
            if ($lastpush) {
                $details[] = get_string('connect:lastpush', 'local_guardlms', userdate($lastpush));
            }
        }

        // Connect / Reconnect in the GuardLMS brand colour, plus Disconnect once
        // the site is connected.
        $buttons = html_writer::link(
            $connecturl,
            $connected
                ? get_string('connect:reconnectbutton', 'local_guardlms')
                : get_string('connect:button', 'local_guardlms'),
            ['class' => 'btn local-guardlms-btn']
        );
        if ($connected) {
            $buttons .= html_writer::link(
                $disconnecturl,
                get_string('connect:disconnectbutton', 'local_guardlms'),
                ['class' => 'btn local-guardlms-btn-disconnect']
            );
        }
        $status .= html_writer::div($buttons, 'mt-2 mb-2');

        // Connection details sit under the button: the action comes first, the
        // dates are reference information.
        if ($details) {
            $status .= html_writer::alist($details);
        }

        $settings->add(new admin_setting_heading(
            'local_guardlms/header',
            $logo . get_string('pluginname', 'local_guardlms'),
            $onboarding
        ));

        $settings->add(new admin_setting_heading(
            'local_guardlms/connection',
            get_string('connect:connectionheading', 'local_guardlms'),
            $status
        ));

        // Real-time monitoring. Deliberately NOT behind advanced mode: this is
        // the user-facing opt-in, and a feature an admin cannot find is a
        // feature that does not exist.
        //
        // The synchronous bootstrap below is gated on this plugin's section
        // actually having been requested, NOT on $ADMIN->fulltree.
        //
        // fulltree does not mean "the admin asked for this page":
        // admin_get_root($reload = false, $requirefulltree = true) defaults to
        // true (lib/adminlib.php:8830), and admin/search.php:31,
        // admin/category.php:40 and admin/settings.php:19 all call it bare. So
        // fulltree is true while building the tree for admin search, for a
        // category listing, and for every other plugin's settings page - and a
        // 5s blocking POST would fire on all of them.
        //
        // Core reads this parameter as PARAM_SAFEDIR (admin/settings.php:6) and
        // puts it back into $PAGE->url, so it is present on the save request
        // too and the bootstrap still runs where it is wanted.
        $sectionrequested = optional_param('section', '', PARAM_SAFEDIR) === 'local_guardlms';

        if ($sectionrequested && $connected && \local_guardlms\local\sdk_config::should_bootstrap()) {
            // Throttle first and unconditionally: a backend that hangs until the
            // timeout must still consume the attempt, or every settings page
            // view pays the full timeout again.
            \local_guardlms\local\sdk_config::note_bootstrap_attempt();
            \local_guardlms\local\sdk_client::resolve(
                'fetch',
                \local_guardlms\local\sdk_client::BOOTSTRAP_TIMEOUT
            );
        }

        // Read the status after the bootstrap, so a backend that answered 404
        // hides the section on this render rather than the next one.
        $sdkstatus = \local_guardlms\local\sdk_config::status();

        // A closure, not a function name. admin_setting::write_setting() guards
        // the callback with is_callable() and skips it silently if the function
        // is not loaded, and lib.php is only included for plugins declaring
        // before_session_start or after_config. A name here would save the
        // toggle and quietly never refresh. The closure reaches an autoloaded
        // class, so it cannot be missing.
        $sdkupdated = function (): void {
            \local_guardlms\task\refresh_sdk_config::queue_if_connected();
        };

        if (!$sdkstatus['hidden']) {
            // Row 2 only reaches here in its not-hidden form, where monitoring
            // is still on against a backend that no longer supports it. That is
            // a warning, not information: the site is loading third-party
            // JavaScript the admin probably wants to stop.
            $alertclass = 'alert alert-info';
            if (in_array($sdkstatus['row'], [2, 4, 5, 7, 8], true)) {
                $alertclass = 'alert alert-warning';
            } else if ($sdkstatus['row'] === 0) {
                $alertclass = 'alert alert-success';
            }

            // Exactly one headline, chosen by the §5.3 precedence chain.
            $sdkdesc = html_writer::div(
                get_string($sdkstatus['headline'], 'local_guardlms', $sdkstatus['headlinedata']),
                $alertclass
            );

            // Advisories render in addition to the headline: a domain mismatch
            // or a missing analytics entitlement is worth saying even on an
            // otherwise healthy site.
            foreach ($sdkstatus['advisories'] as $advisory) {
                $sdkdesc .= html_writer::div(
                    get_string($advisory['key'], 'local_guardlms', $advisory['data']),
                    'alert alert-warning'
                );
            }

            // Never an epoch and never blank, including before the first
            // successful refresh.
            $sdkdesc .= html_writer::tag(
                'p',
                \local_guardlms\local\sdk_config::last_refresh_text(),
                ['class' => 'text-muted']
            );

            if ($connected) {
                $sdkactions = html_writer::link(
                    new moodle_url('/local/guardlms/sdkrefresh.php', ['sesskey' => sesskey()]),
                    get_string('sdk:refreshnow', 'local_guardlms'),
                    ['class' => 'btn local-guardlms-btn']
                );

                // The self-test only proves anything once something would
                // actually be injected.
                //
                // Targets this settings page, not the front page: with the
                // default $CFG->defaulthomepage (My Moodle) index.php redirects
                // a logged-in user to /my/ and drops the query string, so the
                // probe never fires. The settings page never redirects, gets
                // the SDK like every other admin page, and lands the admin
                // back where the result is checked.
                if (\local_guardlms\local\sdk_config::injection_allowed()) {
                    $sdkactions .= html_writer::link(
                        new moodle_url('/admin/settings.php', [
                            'section' => 'local_guardlms',
                            'guardlmsselftest' => 1,
                        ]),
                        get_string('sdk:testerror', 'local_guardlms'),
                        ['class' => 'btn local-guardlms-btn-disconnect']
                    );
                }

                $sdkdesc .= html_writer::div($sdkactions, 'mt-2 mb-2');
            }

            $settings->add(new admin_setting_heading(
                'local_guardlms/realtimeheading',
                get_string('settings:realtimeheading', 'local_guardlms'),
                $sdkdesc
            ));

            $sdkenabled = new admin_setting_configcheckbox(
                'local_guardlms/sdkenabled',
                get_string('settings:sdkenabled', 'local_guardlms'),
                get_string('settings:sdkenabled_desc', 'local_guardlms'),
                0
            );
            // Queue the refresh rather than fetching inline: a slow HTTP call
            // must never block a settings save.
            $sdkenabled->set_updatedcallback($sdkupdated);
            $settings->add($sdkenabled);

            if ($sdkstatus['analyticsdisabled']) {
                $settings->add(new \local_guardlms\admin\setting_configcheckbox_disabled(
                    'local_guardlms/sdkanalytics',
                    get_string('settings:sdkanalytics', 'local_guardlms'),
                    get_string('settings:sdkanalytics_desc', 'local_guardlms'),
                    0,
                    'sdk:analyticsnotinplan'
                ));
            } else {
                $sdkanalytics = new admin_setting_configcheckbox(
                    'local_guardlms/sdkanalytics',
                    get_string('settings:sdkanalytics', 'local_guardlms'),
                    get_string('settings:sdkanalytics_desc', 'local_guardlms'),
                    0
                );
                $sdkanalytics->set_updatedcallback($sdkupdated);
                $settings->add($sdkanalytics);
            }
        }

        $servererrors = new admin_setting_configcheckbox(
            'local_guardlms/servererrorsenabled',
            get_string('settings:servererrorsenabled', 'local_guardlms'),
            get_string('settings:servererrorsenabled_desc', 'local_guardlms'),
            0
        );
        $servererrors->set_updatedcallback([\local_guardlms\local\server_errors::class, 'settings_updated']);
        $settings->add($servererrors);

        $sqlparams = new admin_setting_configcheckbox(
            'local_guardlms/serversqlparams',
            get_string('settings:serversqlparams', 'local_guardlms'),
            get_string('settings:serversqlparams_desc', 'local_guardlms'),
            0
        );
        $sqlparams->set_updatedcallback([\local_guardlms\local\server_errors::class, 'params_updated']);
        $settings->add($sqlparams);

        // Everything below is advanced: an end user only needs the button above.
        // The apikey and the verification token are connection internals written
        // by the connect flow (connect_manager::complete_connect) and are never
        // shown, so they cannot be hand-edited to a replaced key.
        if ($advanced) {
            $settings->add(new \local_guardlms\admin\setting_advanced_marker());

            $settings->add(new admin_setting_heading(
                'local_guardlms/advancedheading',
                get_string('settings:advancedheading', 'local_guardlms'),
                html_writer::div(get_string('settings:advancedwarning', 'local_guardlms'), 'alert alert-warning')
            ));

            // Point the plugin at a different GuardLMS instance. Can also be pinned in
            // config.php with $CFG->forced_plugin_settings['local_guardlms']['baseurl'].
            $settings->add(new admin_setting_configtext(
                'local_guardlms/baseurl',
                get_string('settings:baseurl', 'local_guardlms'),
                get_string('settings:baseurl_desc', 'local_guardlms'),
                \local_guardlms\local\config::DEFAULT_BASEURL,
                PARAM_URL
            ));

            $settings->add(new admin_setting_configtext(
                'local_guardlms/pushpath',
                get_string('settings:pushpath', 'local_guardlms'),
                get_string('settings:pushpath_desc', 'local_guardlms'),
                \local_guardlms\local\config::DEFAULT_PUSHPATH,
                PARAM_PATH
            ));

            // Pin the site URL registered with, and reported to, GuardLMS. Empty
            // means use this site's wwwroot. Needed on cloned/proxied sites where
            // the reported address differs from the one registered at connect.
            $settings->add(new admin_setting_configtext(
                'local_guardlms/siteurloverride',
                get_string('settings:siteurloverride', 'local_guardlms'),
                get_string('settings:siteurloverride_desc', 'local_guardlms', $CFG->wwwroot),
                '',
                PARAM_URL
            ));

            $settings->add(new admin_setting_configcheckbox(
                'local_guardlms/enabled',
                get_string('settings:enabled', 'local_guardlms'),
                get_string('settings:enabled_desc', 'local_guardlms'),
                1
            ));
        }
    }
}
