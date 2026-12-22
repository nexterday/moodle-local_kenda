@local @local_kenda
Feature: Give Simple view to some people
  In order to help people who are new to online courses
  As a manager
  I need to choose the categories and cohorts with Simple view

  Background:
    Given the following "categories" exist:
      | name    | category | idnumber |
      | Starter | 0        | START    |
    And the following "courses" exist:
      | fullname | shortname | category |
      | Biology  | BIO       | START    |
      | Physics  | PHY       | 0        |
    And the following "users" exist:
      | username | firstname | lastname |
      | student1 | Sam       | Student  |
      | student2 | Sue       | Student  |
      | teacher1 | Terry     | Teacher  |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | student1 | BIO    | student        |
      | student2 | PHY    | student        |
      | teacher1 | BIO    | editingteacher |
    And the following config values are set as admin:
      | theme | kenda |

  @javascript
  Scenario: A category gets Simple view
    Given I log in as "admin"
    And I am on the "local_kenda > Simple view" page
    When I set the field "Categories" to "Starter"
    And I press "Save changes"
    Then I should see "Changes saved"
    And I log out
    And I am on the "Biology" course page logged in as "student1"
    And "body.kenda-simple" "css_element" should exist
    And I log out
    And I am on the "Physics" course page logged in as "student2"
    And "body.kenda-simple" "css_element" should not exist
    And I log out
    And I am on the "Biology" course page logged in as "teacher1"
    And "body.kenda-simple" "css_element" should not exist
