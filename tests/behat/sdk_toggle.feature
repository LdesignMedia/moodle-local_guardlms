@local @local_guardlms
Feature: Real-time monitoring settings tell an admin what is going on
  In order to switch on real-time monitoring without support
  As an administrator
  I need the settings page to state exactly one reason when it is not working

  # These scenarios assert the end-to-end rendering. The copy-edit-proof half of
  # each criterion - that the correct lang-string KEY is selected by the
  # precedence chain - is asserted in tests/sdk_config_test.php against
  # sdk_config::status(), because no core Behat step can assert a string by key.
  # Split deliberately: rewording a string breaks only the scenario below, and
  # the chain itself stays guarded by the unit test.
  #
  # The synchronous bootstrap fetch is suppressed under Behat
  # (sdk_config::should_bootstrap() returns false when BEHAT_SITE_RUNNING is
  # set): a test site must never call the live backend, and the error response
  # would overwrite the fixture state these scenarios assert.
  #
  # The sdkrefresh.php refusal paths (missing sesskey, missing capability) have
  # no scenario either: Moodle renders those as fatal-error pages, and Behat's
  # automatic after-step exception check fails any step that lands on one, so
  # the refusal can never be asserted this way. Both guards are single core
  # calls (require_capability before require_sesskey, so the capability fails
  # first and does not leak that the endpoint exists).
  #
  # The precedence chain is 2 -> 5 -> 4 -> 7 -> 1. Rows 3 and 6 are
  # advisories and render alongside whichever headline the chain selected.

  Background:
    Given the following config values are set as admin:
      | apikey         | push-key-from-connect | local_guardlms |
      | connectedat    | 1753660800            | local_guardlms |
      | sdkrefreshedat | 1753660800            | local_guardlms |
    And I log in as "admin"

  Scenario: UX0 Enabling real-time monitoring takes one tick and one save
    Given the following config values are set as admin:
      | sdkkey                | glms_aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa | local_guardlms |
      | sdkurl                | https://dashboard.guardlms.com/sdk/guardlms.min.js?v=abc123def456   | local_guardlms |
      | sdkerrorsendpoint     | https://dashboard.guardlms.com/api/sdk/errors/collect               | local_guardlms |
      | sdkbackendenabled     | 1                                                            | local_guardlms |
      | sdksubscriptionactive | 1                                                            | local_guardlms |
      | sdkanalyticsallowed   | 1                                                            | local_guardlms |
      | sdkenabled            | 0                                                            | local_guardlms |
    When I navigate to "Plugins > Local plugins > GuardLMS" in site administration
    Then I should see "Real-time monitoring"
    And I should see "This site is ready for real-time monitoring. Tick the box below and save to switch it on."
    # Two clicks, and nothing is typed or pasted: the key arrived with the connection.
    When I set the field "Enable real-time monitoring" to "1"
    And I press "Save changes"
    And I navigate to "Plugins > Local plugins > GuardLMS" in site administration
    Then I should see "Real-time monitoring is active. Errors from this site are being reported to GuardLMS."

  Scenario: UX1 A site that has not fetched its key is told to refresh
    Given the following config values are set as admin:
      | sdkrefreshedat | 0 | local_guardlms |
    When I navigate to "Plugins > Local plugins > GuardLMS" in site administration
    Then I should see "The monitoring key has not been fetched yet. Use Refresh now to fetch it."
    And I should see "Refresh now"
    And I should see "No successful refresh yet."
    And I should not see "January 1970"

  Scenario: UX2 A GuardLMS that predates the feature hides the section entirely
    # Rows 1 and 7 are also true here; row 2 outranks both and says nothing at all.
    Given the following config values are set as admin:
      | sdkbackendunsupported | 1                  | local_guardlms |
      | sdkrefresherror       | connection refused | local_guardlms |
      | sdkrefreshedat        | 0                  | local_guardlms |
    When I navigate to "Plugins > Local plugins > GuardLMS" in site administration
    Then I should not see "Real-time monitoring"
    And I should not see "connection refused"
    And I should not see "The monitoring key has not been fetched yet. Use Refresh now to fetch it."

  Scenario: UX3 A plan without analytics disables the analytics box and says why
    Given the following config values are set as admin:
      | sdkerrorsendpoint     | https://api.guardlms.com/api/sdk/errors/collect             | local_guardlms |
      | sdkkey                | glms_aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa | local_guardlms |
      | sdkurl                | https://dashboard.guardlms.com/sdk/guardlms.min.js?v=abc123def456   | local_guardlms |
      | sdkbackendenabled     | 1                                                            | local_guardlms |
      | sdksubscriptionactive | 1                                                            | local_guardlms |
      | sdkanalyticsallowed   | 0                                                            | local_guardlms |
    When I navigate to "Plugins > Local plugins > GuardLMS" in site administration
    Then I should see "Analytics is not included in your GuardLMS plan."
    # An advisory: the headline chosen by the chain still renders.
    And I should see "This site is ready for real-time monitoring. Tick the box below and save to switch it on."
    And the "id_s_local_guardlms_sdkanalytics" "field" should be disabled

  Scenario: UX4 An inactive subscription is stated and outranks rows 7 and 1
    Given the following config values are set as admin:
      | sdkkey                | glms_aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa | local_guardlms |
      | sdkbackendenabled     | 1                                                            | local_guardlms |
      | sdksubscriptionactive | 0                                                            | local_guardlms |
      | sdkrefresherror       | connection refused                                           | local_guardlms |
    When I navigate to "Plugins > Local plugins > GuardLMS" in site administration
    Then I should see "No active GuardLMS subscription - real-time data is not being collected."
    And I should not see "connection refused"

  Scenario: UX5 The dashboard master switch outranks rows 4, 7 and 1
    Given the following config values are set as admin:
      | sdkbackendenabled     | 0                  | local_guardlms |
      | sdksubscriptionactive | 0                  | local_guardlms |
      | sdkrefresherror       | connection refused | local_guardlms |
    When I navigate to "Plugins > Local plugins > GuardLMS" in site administration
    Then I should see "Real-time monitoring is turned off in the GuardLMS dashboard."
    And I should not see "No active GuardLMS subscription - real-time data is not being collected."
    And I should not see "connection refused"
    And I should not see "The monitoring key has not been fetched yet. Use Refresh now to fetch it."

  Scenario: UX6 A domain mismatch names both hosts as an advisory
    Given the following config values are set as admin:
      | sdkkey                 | glms_aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa | local_guardlms |
      | sdkerrorsendpoint      | https://api.guardlms.com/api/sdk/errors/collect              | local_guardlms |
      | sdkurl                 | https://dashboard.guardlms.com/sdk/guardlms.min.js?v=abc123def456   | local_guardlms |
      | sdkbackendenabled      | 1                                                            | local_guardlms |
      | sdksubscriptionactive  | 1                                                            | local_guardlms |
      | sdkanalyticsallowed    | 1                                                            | local_guardlms |
      | sdkalloweddomains      | ["example.com"]                                              | local_guardlms |
      | sdkalloweddomainsmatch | 0                                                            | local_guardlms |
    When I navigate to "Plugins > Local plugins > GuardLMS" in site administration
    Then I should see "GuardLMS only accepts data from example.com"
    And I should see "Update Allowed domains in the GuardLMS dashboard."
    And I should see "This site is ready for real-time monitoring. Tick the box below and save to switch it on."

  Scenario: UX7 A failed refresh shows the reason, a retry, and a real last-success line
    # Rows 7 and 1 are both true; row 7 wins, and the date must never be an epoch.
    Given the following config values are set as admin:
      | sdkrefreshedat  | 0                                       | local_guardlms |
      | sdkrefresherror | Could not resolve host dashboard.guardlms.com | local_guardlms |
    When I navigate to "Plugins > Local plugins > GuardLMS" in site administration
    Then I should see "Could not resolve host dashboard.guardlms.com"
    And I should see "Refresh now"
    And I should see "No successful refresh yet."
    And I should not see "January 1970"
    And I should not see "The monitoring key has not been fetched yet. Use Refresh now to fetch it."

  Scenario: UX7 A site that has refreshed before shows when that was
    # A site with a payload also has the dashboard and subscription flags the
    # payload carried; without them rows 5/4 would outrank the refresh error.
    Given the following config values are set as admin:
      | sdkbackendenabled     | 1                                       | local_guardlms |
      | sdksubscriptionactive | 1                                       | local_guardlms |
      | sdkrefresherror       | Could not resolve host dashboard.guardlms.com | local_guardlms |
    When I navigate to "Plugins > Local plugins > GuardLMS" in site administration
    Then I should see "Could not resolve host dashboard.guardlms.com"
    And I should see "Last successful refresh:"
    And I should not see "No successful refresh yet."

  Scenario: SQL parameter sharing requires an additional choice after the warning
    When I navigate to "Plugins > Local plugins > GuardLMS" in site administration
    Then I should see "SQL values may contain personal or confidential data"
    And the field "Include SQL parameter values for debugging" matches value "0"
    When I set the field "Report PHP and SQL errors" to "1"
    And I press "Save changes"
    And I navigate to "Plugins > Local plugins > GuardLMS" in site administration
    Then the field "Include SQL parameter values for debugging" matches value "0"
    When I set the field "Include SQL parameter values for debugging" to "1"
    And I press "Save changes"
    And I navigate to "Plugins > Local plugins > GuardLMS" in site administration
    Then the field "Include SQL parameter values for debugging" matches value "1"

  Scenario: Invalid monitoring configuration never advertises a working script
    Given the following config values are set as admin:
      | sdkkey                | glms_synthetic                              | local_guardlms |
      | sdkurl                | https://custom.example/sdk.js               | local_guardlms |
      | sdkerrorsendpoint     | https://api.guardlms.com/api/sdk/errors/collect | local_guardlms |
      | sdkbackendenabled     | 1                                           | local_guardlms |
      | sdksubscriptionactive | 1                                           | local_guardlms |
      | sdkenabled            | 1                                           | local_guardlms |
    When I navigate to "Plugins > Local plugins > GuardLMS" in site administration
    Then I should see "The monitoring script URL is missing or blocked"
    And I should not see "Real-time monitoring is active"
    And I should not see "Send a test error"
    And I should see "Refresh now"
