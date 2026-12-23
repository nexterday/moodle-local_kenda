@local @local_kenda
Feature: Change the look of the site in a draft
  In order to change my site without surprises
  As a person who manages the site
  I need a draft, a preview and older versions to go back to

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | manager1 | Mia       | Manager  |
      | custom1  | Cat       | Custom   |
      | teacher1 | Terry     | Teacher  |
      | student1 | Sam       | Student  |
    And the following "roles" exist:
      | shortname | name     | archetype |
      | designer  | Designer |           |
    And the following "permission overrides" exist:
      | capability                | permission | role     | contextlevel | reference |
      | local/kenda:managepresets | Allow      | designer | System       |           |
      | moodle/site:configview    | Allow      | designer | System       |           |
    And the following "categories" exist:
      | name     | category | idnumber |
      | Medicine | 0        | MED      |
    And the following "system role assigns" exist:
      | user     | role     |
      | manager1 | manager  |
      | custom1  | designer |
    And the following "courses" exist:
      | fullname  | shortname | category |
      | First aid | AID       | MED      |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | AID    | editingteacher |
      | student1 | AID    | student        |
    And the following config values are set as admin:
      | theme | kenda |

  @javascript @accessibility
  Scenario: A look is tried, previewed, published and taken back
    Given I log in as "manager1"
    And I am on the "local_kenda > Studio" page
    And I should see "White text is easy to read"
    When I set the field "Brand colour" to "#ffdd00"
    Then I should see "Buttons get black text"
    And I press "Undo"
    And the field "Brand colour" matches value ""
    And I set the field "Brand colour" to "#123456"
    And I set the field "Preset" to "Medicine and labs"
    And I should see "Rotations and labs" in the ".local-kenda-sample" "css_element"
    And the "region-main" "region" should meet accessibility standards
    And I press "Save as a draft"
    And I should see "The draft is saved."
    And I should see "Brand colour" in the "[data-region=local-kenda-draft]" "css_element"
    And I press "Look at the site with the draft"
    And I should see "You are looking at the draft."
    And the Kenda page colour should be "#123456"
    And the page should meet accessibility standards
    And I follow "Open the Studio"
    And I set the field "Name of the version (optional)" to "Spring"
    And I press "Publish"
    And I click on "Publish" "button" in the "Publish" "dialogue"
    And I should see "The draft is published for everybody."
    And I should not see "You are looking at the draft."
    And I follow "Versions"
    And I should see "In use" in the "Spring" "list_item"
    And the "region-main" "region" should meet accessibility standards
    And I press "Go back to: Before the next version"
    And I click on "Go back to this version" "button" in the "Go back to this version" "dialogue"
    And I should see "The site is back at that version."
    And I follow "Look"
    And the field "Brand colour" matches value ""
    And the field "Preset" matches value "University"

  @javascript
  Scenario: Others see nothing of a draft, and not everybody may publish
    Given I log in as "custom1"
    And I am on the "local_kenda > Studio" page
    When I set the field "Brand colour" to "#123456"
    And I press "Save as a draft"
    Then I should see "Somebody who may publish has to do that."
    And I should not see "Publish" in the "[data-region=local-kenda-draft]" "css_element"
    And I press "Look at the site with the draft"
    And the Kenda page colour should be "#123456"
    And I press "End the preview"
    And I should see "The preview has ended."
    And the Kenda page colour should be ""
    And I log out
    And I log in as "student1"
    And I should not see "You are looking at the draft."
    And the Kenda page colour should be ""

  @javascript @_file_upload
  Scenario: The site gets a logo, and its colour becomes the brand colour
    Given I log in as "admin"
    And I am on the "local_kenda > Studio" page
    And I press "Take the colour of the logo"
    And I should see "There is no logo with a clear colour yet."
    When I upload "local/kenda/tests/fixtures/logo.png" file to "Logo" filemanager
    And I press "Take the colour of the logo"
    Then the field "Brand colour" matches value "#c81e4a"
    And I press "Save as a draft"
    And I press "Publish"
    And I click on "Publish" "button" in the "Publish" "dialogue"
    And I am on the "local_kenda > Versions" page
    And I log out
    And I log in as "student1"
    And "//*[contains(@class, 'navbar')]//img[contains(@src, 'local_kenda/logo')]" "xpath_element" should exist

  @javascript
  Scenario: The start page for teaching and the additions change
    Given I log in as "admin"
    And I am on the "local_kenda > Start pages" page
    When I set the following fields to these values:
      | own_teaching | My own choice |
      | teaching_0   | Your courses  |
      | teaching_1   | None          |
      | teaching_2   | None          |
      | teaching_3   | None          |
    And I press "Save as a draft"
    And I should see "Teaching" in the "[data-region=local-kenda-draft]" "css_element"
    And I press "Publish"
    And I click on "Publish" "button" in the "Publish" "dialogue"
    And I am on the "local_kenda > Additions" page
    And I set the field "Help in the site administration" to "0"
    And I set the field "See it as a student" to "0"
    And I press "Save as a draft"
    And I press "Publish"
    And I click on "Publish" "button" in the "Publish" "dialogue"
    And I am on the "local_kenda > Administration" page
    And I should see "Site administration"
    Then "[data-region=local-kenda-hub]" "css_element" should not exist
    And I log out
    And I log in as "teacher1"
    And I click on "Teaching" "button" in the ".kenda-rail" "css_element"
    And I should see "Your courses" in the "[data-card=coursehealth]" "css_element"
    And I should not see "People to check on"
    And I am on "First aid" course homepage
    And "Check this course" "link" should exist
    And "See it as a student" "button" should not exist

  @javascript @accessibility
  Scenario: A category has its own colours and layout
    Given I log in as "admin"
    And I am on the "Medicine" category page
    And I navigate to "Kenda look" in current page administration
    And I should not see "Accent colour"
    When I set the field "Preset" to "Medicine and labs"
    And I set the field "Brand colour" to "#123456"
    And I set the field "Layout of the course page" to "Course format only"
    And the "region-main" "region" should meet accessibility standards
    And I press "Save changes"
    Then I should see "Changes saved"
    And the field "Brand colour" matches value "#123456"
    And I log out
    And I am on the "First aid" course page logged in as "student1"
    And the Kenda page colour should be "#123456"

  @javascript @accessibility
  Scenario: The site administration starts with the places that people need most
    Given the following config values are set as admin:
      | brandcolor | #123456 | theme_kenda |
    And I log in as "admin"
    When I am on the "local_kenda > Administration" page
    Then I should see "Everything in: Users"
    And the "[data-region=local-kenda-hub]" "css_element" should meet accessibility standards
    And I click on "Changed settings" "link" in the "[data-region=local-kenda-hub]" "css_element"
    And I click on "Brand colour" "link"
    And I should see "Rounded corners"
    And I press "Only changed settings"
    And I should see "Brand colour"
    And I should not see "Rounded corners"
    And I reload the page
    And I should not see "Rounded corners"
    And I press "Only changed settings"
    And I should see "Rounded corners"

  @javascript
  Scenario: Links of the navigation are moved without the mouse
    Given I log in as "manager1"
    And I am on the "local_kenda > Navigation" page
    And I follow "Add a link"
    And I set the following fields to these values:
      | Text    | Library    |
      | Address | /index.php |
    And I press "Save changes"
    And I follow "Add a link"
    And I set the following fields to these values:
      | Text    | Canteen    |
      | Address | /index.php |
    And I press "Save changes"
    And "Library" "link" should appear before "Canteen" "link" in the "region-main" "region"
    When I press "Move Library"
    And I follow "After \"Canteen\""
    Then I should see "The link was moved."
    And "Canteen" "link" should appear before "Library" "link" in the "region-main" "region"
    And I reload the page
    And "Canteen" "link" should appear before "Library" "link" in the "region-main" "region"
