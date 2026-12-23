@local @local_kenda
Feature: Choose a preset for the site and for categories
  In order to give my institution its own look
  As a person who manages the site
  I need to choose, import and export presets

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | manager1 | Mia       | Manager  |
      | custom1  | Cat       | Custom   |
      | drafter1 | Dee       | Drafter  |
      | teacher1 | Terry     | Teacher  |
      | both1    | Bo        | Both     |
    And the following "roles" exist:
      | shortname | name     | archetype |
      | designer  | Designer |           |
      | drafter   | Drafter  |           |
    And the following "permission overrides" exist:
      | capability                 | permission | role     | contextlevel | reference |
      | local/kenda:managepresets  | Allow      | designer | System       |           |
      | local/kenda:publish        | Allow      | designer | System       |           |
      | local/kenda:managepresets  | Allow      | drafter  | System       |           |
      | moodle/site:configview     | Allow      | designer | System       |           |
      | moodle/site:configview     | Allow      | drafter  | System       |           |
    And the following "system role assigns" exist:
      | user     | role     |
      | manager1 | manager  |
      | custom1  | designer |
      | drafter1 | drafter  |
    And the following "categories" exist:
      | name     | category | idnumber |
      | Medicine | 0        | MED      |
      | Nursing  | MED      | NUR      |
      | Law      | 0        | LAW      |
    And the following "courses" exist:
      | fullname    | shortname | category |
      | First aid   | AID       | NUR      |
      | Civil law   | CIV       | LAW      |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | AID    | editingteacher |
      | both1    | AID    | editingteacher |
      | both1    | CIV    | student        |
    And the following config values are set as admin:
      | theme | kenda |

  Scenario Outline: People who may manage presets change the one of the site
    Given I log in as "<user>"
    And I am on the "local_kenda > Presets" page
    And I should see "Used on this site" in the "University" "local_kenda > Preset"
    When I press "Use Kids on this site"
    Then I should see "Kids is now used on this site."
    And I should see "Used on this site" in the "Kids" "local_kenda > Preset"
    And I should not see "Used on this site" in the "University" "local_kenda > Preset"

    Examples:
      | user     |
      | admin    |
      | manager1 |
      | custom1  |

  Scenario: People who may not publish cannot change the preset of the site
    Given I log in as "drafter1"
    When I am on the "local_kenda > Presets" page
    Then I should see "Only people who may publish can change the preset of the site."
    And "Use Kids on this site" "button" should not exist

  Scenario: The page is part of the site administration
    Given I log in as "admin"
    And I am on the "local_kenda > Administration" page
    When I follow "Kenda presets"
    Then I should see "Categories with their own look"

  @javascript
  Scenario: A category has its own look, for everybody in its courses
    Given I log in as "admin"
    And I am on the "local_kenda > Presets" page
    When I set the field "Category" to "Medicine"
    And I set the field "Preset" to "Medicine and labs"
    And I press "Apply to category"
    Then I should see "Medicine and labs is now used in Medicine."
    And I log out
    And I am on the "First aid" course page logged in as "both1"
    And the Kenda page colour should be "#0f766e"
    And I am on "Civil law" course homepage
    And the Kenda page colour should be ""
    And I log out
    And I log in as "admin"
    And I am on the "local_kenda > Presets" page
    And I press "Use the preset of the site for Medicine"
    And I click on "Use the preset of the site" "button" in the "Use the preset of the site" "dialogue"
    And I should see "Medicine uses the preset of the site again."
    And I am on "First aid" course homepage
    And the Kenda page colour should be ""

  Scenario: The settings of the theme win, and the page says so
    Given the following config values are set as admin:
      | brandcolor | #123456 | theme_kenda |
    And I log in as "admin"
    When I am on the "local_kenda > Presets" page
    Then I should see "they win over the preset"
    And I follow "Open the theme settings"
    And I should see "Brand colour"

  @javascript @_file_upload
  Scenario: Import, use, export and delete a preset
    Given I log in as "admin"
    And I am on the "local_kenda > Presets" page
    When I upload "local/kenda/tests/fixtures/broken.json" file to "Preset file" filemanager
    And I press "Import a preset"
    Then I should see "\"tokens.primary\" must be a colour such as #2563eb."
    And I am on the "local_kenda > Presets" page
    And I upload "local/kenda/tests/fixtures/music.json" file to "Preset file" filemanager
    And I press "Import a preset"
    And I should see "Music school was imported."
    And I should see "Corners: 4 pixels" in the "Music school" "local_kenda > Preset"
    And following "Export Music school" should download a file that:
      | Contains text | "shortname": "music" |
    And I press "Delete Music school"
    And I click on "Delete" "button" in the "Delete" "dialogue"
    And I should see "Music school was deleted."
    And I should not see "Corners: 4 pixels"
