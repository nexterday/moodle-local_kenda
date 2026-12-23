@local @local_kenda
Feature: Add links to the navigation and pin pages
  In order to bring people to the right places
  As a person who manages the site
  I need links for the people they are meant for, and everybody can pin pages of their own

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | teacher1 | Terry     | Teacher  |
      | student1 | Sam       | Student  |
      | both1    | Bo        | Both     |
      | custom1  | Cat       | Custom   |
    And the following "roles" exist:
      | shortname | name   | archetype |
      | editor    | Editor |           |
    And the following "permission overrides" exist:
      | capability                   | permission | role   | contextlevel | reference |
      | local/kenda:managenavigation | Allow      | editor | System       |           |
      | moodle/site:configview       | Allow      | editor | System       |           |
    And the following "system role assigns" exist:
      | user    | role   |
      | custom1 | editor |
    And the following "courses" exist:
      | fullname  | shortname |
      | Biology   | BIO       |
      | Chemistry | CHE       |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | BIO    | editingteacher |
      | student1 | BIO    | student        |
      | both1    | BIO    | editingteacher |
      | both1    | CHE    | student        |
    And the following "activities" exist:
      | activity | name    | course | idnumber |
      | page     | Reading | BIO    | reading  |
    And the following config values are set as admin:
      | theme | kenda |

  @javascript
  Scenario: A link is only shown to the people it is meant for
    Given I log in as "custom1"
    And I am on the "local_kenda > Navigation" page
    And I follow "Add a link"
    And I set the following fields to these values:
      | Text    | Staff room         |
      | Address | javascript:alert() |
    And I expand all fieldsets
    And I set the field "Roles" to "Teacher"
    And I press "Save changes"
    And I should see "must be a page of this site"
    And I set the field "Address" to "/course/index.php"
    When I press "Save changes"
    Then I should see "Staff room was saved."
    And I should see "Some people"
    And "Staff room" "link" should not exist in the ".kenda-rail" "css_element"
    And I log out
    And I log in as "student1"
    And "Staff room" "link" should not exist in the ".kenda-rail" "css_element"
    And I log out
    And I log in as "both1"
    And I click on "Staff room" "link" in the ".kenda-rail" "css_element"
    And I should see "Chemistry"
    And ".kenda-rail [aria-current=page]" "css_element" should exist
    And I log out
    And I log in as "custom1"
    And I am on the "local_kenda > Navigation" page
    And I press "Delete Staff room"
    And I click on "Delete" "button" in the "Delete the link" "dialogue"
    And I should see "Staff room was deleted."
    And I should see "No links yet."

  @javascript @accessibility
  Scenario: A link goes into a list in the bar at the top
    Given I log in as "admin"
    And I am on the "local_kenda > Navigation" page
    And I follow "Add a link"
    And I set the following fields to these values:
      | Text    | Campus            |
      | Address | /course/index.php |
      | Place   | Bar at the top    |
    And I press "Save changes"
    And I follow "Add a link"
    And I set the following fields to these values:
      | Text              | Catalogue            |
      | Address           | /course/search.php   |
      | Place             | Bar at the top       |
      | In the list of    | Campus               |
    And I press "Save changes"
    And I follow "Add a link"
    And I set the following fields to these values:
      | Text              | Timetable          |
      | Address           | /calendar/view.php |
      | Place             | Bar at the top     |
      | Open in a new tab | 1                  |
    And I press "Save changes"
    And I should see "New tab"
    And the "region-main" "region" should meet accessibility standards
    And I log out
    When I am on the "reading" "Activity" page logged in as "student1"
    Then I should not see "Catalogue" in the ".primary-navigation" "css_element"
    And I click on "Campus" "text" in the ".primary-navigation" "css_element"
    And I should see "Catalogue" in the ".primary-navigation" "css_element"
    And I click on "Timetable" "text" in the ".primary-navigation" "css_element"
    And I switch to a second window
    And ".calendarwrapper" "css_element" should be visible
    And I close all opened windows
    And I change window size to "mobile"
    And I am on the "reading" "Activity" page
    And I click on "[data-kenda-panel=more]" "css_element" in the ".navbar" "css_element"
    And I should see "Campus: Catalogue" in the "#kenda-panel-more" "css_element"

  Scenario: The page is part of the site administration
    Given I log in as "admin"
    And I am on the "local_kenda > Administration" page
    When I follow "Kenda navigation"
    Then I should see "Add a link"

  @javascript
  Scenario: A student pins a page and removes the pin
    Given I am on the "reading" "Activity" page logged in as "student1"
    When I click on "Pin this page" "button" in the ".kenda-rail" "css_element"
    Then I should see "The page is pinned."
    And "Reading" "link" should be visible
    And I log out
    And I log in as "student1"
    And I click on "Reading" "link" in the ".kenda-rail .kenda-pins" "css_element"
    And I should see "Reading" in the "page-header" "region"
    And I click on "Pin this page" "button" in the ".kenda-rail" "css_element"
    And I should see "The pin is removed."
    And I reload the page
    And "Reading" "link" should not exist in the ".kenda-rail" "css_element"

  @javascript @accessibility
  Scenario: The preset for companies has its entries in the bar at the top
    Given I log in as "admin"
    And I am on the "local_kenda > Presets" page
    And I press "Use Enterprise on this site"
    And I click on "Use on this site" "button" in the "Use on this site" "dialogue"
    And I log out
    When I am on the "reading" "Activity" page logged in as "student1"
    Then I should see "My workspace" in the ".kenda-top-item" "css_element"
    And ".kenda-rail" "css_element" should not exist
    And the page should meet accessibility standards
    And I click on ".kenda-top-item [data-kenda-panel=courses]" "css_element"
    And I should see "Biology" in the "#kenda-panel-courses" "css_element"

  @javascript @accessibility
  Scenario: The page to manage links can be used by everybody
    Given I log in as "admin"
    When I am on the "local_kenda > Navigation" page
    Then the "region-main" "region" should meet accessibility standards
