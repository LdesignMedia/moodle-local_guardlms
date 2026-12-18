# Changelog

## 1.13.3 — Unreleased

- Require a valid HTTPS collection endpoint for PHP and SQL error reports, including scheduled retries. HTTP endpoints no longer receive reports.

## 1.13.2 — 2026-12-18

- Restore the HTTP method, filtered query string and filtered GET and POST fields for web errors. Imported SQL logs omit request context.
- **Review existing opt-ins before upgrading.** If **Report PHP and SQL errors** is already enabled, sharing these fields resumes automatically. Common credential fields are masked, but other personal data or secrets can remain. See [monitoring privacy details](docs/monitoring.md).

## 1.13.1 — 2026-12-18

- Mask SQL literals and omit query strings and form fields from error reports. Sharing bound SQL parameter values requires a separate opt-in, off by default. Values can contain personal data.
- Reset monitoring choices and exclude previously queued SQL errors when disconnecting or switching websites.
- Check the browser SDK origin and HTTPS error endpoint. Refresh monitoring settings daily through Moodle cron. Complete the Moodle upgrade to register the task.
- Validate inventory and error acknowledgements. Retrying partially accepted batches can duplicate reports.
- Use the declaring manifest for bundled libraries with wildcard paths so the inventory can be accepted.
- Report aggregate Moodle LTI proxy registrations awaiting review and configured tool types with explicit name or email sharing settings.

## 1.12.2 — 2026-12-15

- Preserve the last successful inventory time and HTTP status when GuardLMS ignores an older snapshot. The push now reports that a newer inventory is already stored.

## 1.12.1 — 2026-12-02

- Declare GuardLMS for Moodle stable. Requires Moodle 3.9 or later and includes no database migrations.
- Avoid a PHP 8.5 deprecation when sending optional server error reports.

## 1.12.0

- Forward bounded enrolment-method enablement/usage and configured external executable metadata for reviewed CVE prerequisites, without exposing paths or personal records.

- Add metadata-only PCNTL presence and FFI configuration observations for optional web-runtime hardening advisories; preserve preload and unknown states.

- Report runtime-scoped phpinfo availability without executing the function or exporting PHP configuration. Requires the GuardLMS receiver for issue #2935 before upgrading. CLI pushes do not establish web-runtime availability.

## 1.11.0 — 2026-11-08

- Report bundled core and plugin dependency metadata through the authenticated
  inventory channel, including package locations and coverage limitations.
- Synchronize monitoring SDK release metadata and advance the plugin build after 1.10.1.

## 1.10.1 — 2026-11-08

- Include the CAMP listing manifest and automated release workflow in the tagged
  source so CAMP can independently rebuild and verify this release for distribution.
- Exclude development files and registry metadata from distribution ZIPs through
  `.gitattributes`.
- Synchronize the plugin and monitoring SDK release metadata to 1.10.1.

The plugin retains its alpha maturity and existing Moodle compatibility. This
release introduces no database migrations or changes to monitoring behavior.
