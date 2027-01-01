@local @local_kenda
Feature: See what needs me first when I teach or manage with Kenda
  In order to spend my time where it helps
  As a person who teaches or manages
  I need an overview on my dashboard

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | student1 | Sam       | Student  |
      | student2 | Mia       | Student  |
      | teacher1 | Terry     | Teacher  |
    And the following "courses" exist:
      | fullname  | shortname | enablecompletion | startdate       |
      | Biology   | BIO       | 1                | ##-90 days##    |
      | Chemistry | CHE       | 1                | ##-90 days##    |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | student1 | BIO    | student        |
      | student2 | BIO    | student        |
      | teacher1 | BIO    | editingteacher |
      | teacher1 | CHE    | student        |
    And the following "activities" exist:
      | activity | name        | course | idnumber | assignsubmission_onlinetext_enabled | submissiondrafts |
      | assign   | Draw a cell | BIO    | draw     | 1                                   | 0                |
      | assign   | Heart essay | BIO    | essay    | 1                                   | 0                |
    And the following "mod_assign > submissions" exist:
      | assign | user     | onlinetext |
      | draw   | student1 | My cell    |
      | draw   | student2 | Her cell   |
      | essay  | student1 | My heart   |
    And the following config values are set as admin:
      | theme | kenda |

  @javascript @accessibility
  Scenario: A teacher grades one thing after the other
    Given I log in as "teacher1"
    And I should see "Chemistry" in the ".kenda-home" "css_element"
    When I click on "Teaching" "button" in the ".kenda-rail" "css_element"
    Then I should see "3 pieces of work to grade" in the ".kenda-hero" "css_element"
    And I should see "Draw a cell" in the "[data-card=grading]" "css_element"
    And I should see "of 2 were here in the last seven days" in the "[data-card=coursehealth]" "css_element"
    And I should not see "Chemistry" in the ".kenda-overview" "css_element"
    And the page should meet accessibility standards with "best-practice" extra tests
    And I click on "Heart essay" "link" in the "[data-card=grading]" "css_element"
    And I should see "Sam Student"
    And I set the field "Grade out of 100" to "80"
    And I press "Save changes"
    And I am on the "local_kenda > Grading" page
    And I should see "2 pieces of work to grade"
    And I should not see "Heart essay"
    And the "region-main" "region" should meet accessibility standards

  Scenario: Somebody who teaches and has no work to grade is told so
    Given the following "course enrolments" exist:
      | user     | course | role    |
      | student2 | CHE    | teacher |
    When I am on the "local_kenda > Grading" page logged in as "student2"
    Then I should see "Nothing waits for a grade"
    And I should not see "Draw a cell"

  @javascript
  Scenario Outline: The list of work to grade is closed for people who do not teach
    Given the following "users" exist:
      | username | firstname | lastname |
      | newcomer | Nora      | New      |
    When I log in as "<user>"
    Then the "Grading" page of Kenda should refuse me

    Examples:
      | user     |
      | student1 |
      | newcomer |
      | guest    |

  @javascript @accessibility
  Scenario: An administrator sees what is worth a look
    Given I log in as "admin"
    When I click on "Admin" "button" in the ".kenda-rail" "css_element"
    Then I should see "worth a look" in the ".kenda-hero" "css_element"
    And I should see "Additional plugins" in the "[data-card=plugins]" "css_element"
    And the page should meet accessibility standards with "best-practice" extra tests
