@local @local_kenda
Feature: See what needs my attention in the Kenda inbox
  In order to know what to do next
  As a person with one or more roles
  I need one list that I can put things off from

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | student1 | Sam       | Student  |
    And the following "courses" exist:
      | fullname | shortname |
      | Biology  | BIO       |
    And the following "course enrolments" exist:
      | user     | course | role    |
      | student1 | BIO    | student |
    And the following "activities" exist:
      | activity | name        | course | idnumber | duedate           | assignsubmission_onlinetext_enabled |
      | assign   | Draw a cell | BIO    | draw     | ##now +5 days##   | 1                                   |
      | assign   | Heart essay | BIO    | essay    | ##now -1 day##    | 1                                   |
      | page     | Reading     | BIO    | reading  |                   |                                     |
    And the following config values are set as admin:
      | theme | kenda |

  @javascript @accessibility
  Scenario: A student puts something off and brings it back
    Given I log in as "student1"
    When I click on "Inbox" "link" in the ".kenda-rail" "css_element"
    Then I should see "Heart essay" in the "[data-section=overdue]" "css_element"
    And I should see "Draw a cell" in the "[data-section=soon]" "css_element"
    And ".kenda-rail [aria-current=page]" "css_element" should exist
    And the "region-main" "region" should meet accessibility standards
    And I click on "Later" "button" in the "[data-section=soon]" "css_element"
    And I click on "Tomorrow morning" "button" in the "[data-section=soon]" "css_element"
    And I should see "Comes back"
    And I should see "Draw a cell" in the "[data-section=snoozed]" "css_element"
    And I click on "Bring back" "button" in the "[data-section=snoozed]" "css_element"
    And I should see "Draw a cell" in the "[data-section=soon]" "css_element"
    And I click on "Draw a cell" "link" in the "[data-section=soon]" "css_element"
    And I should see "Draw a cell" in the "page-header" "region"

  @javascript
  Scenario: A student sorts out pinned pages
    Given I am on the "reading" "Activity" page logged in as "student1"
    And I click on "Pin this page" "button" in the ".kenda-rail" "css_element"
    And I should see "The page is pinned."
    When I am on the "local_kenda > Inbox" page
    And I should see "Reading" in the "[data-section=pins]" "css_element"
    And I click on "Remove the pin: Reading" "button"
    Then I should see "The pin is removed."
    And "Reading" "link" should not exist in the ".kenda-rail" "css_element"
