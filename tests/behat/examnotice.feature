@local @local_examnotice
Feature: Exam notice administration and student acknowledgement
  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Student   | One      | student1@example.com |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user     | course | role    |
      | student1 | C1     | student |

  Scenario: Administrator saves notice content
    Given I log in as "admin"
    When I visit "/local/examnotice/admin/manage.php"
    And I set the field "Modal title" to "Custom exam notice"
    And I set the field "Modal body content" to "Please prepare for the exam"
    And I press "Save changes"
    Then I should see "Changes saved"
    And I visit "/local/examnotice/admin/manage.php"
    And the field "Modal title" matches value "Custom exam notice"
    And the field "Modal body content" matches value "Please prepare for the exam"

  Scenario: A student cannot manage notices
    Given I log in as "student1"
    Then exam notice visiting "/local/examnotice/admin/manage.php" reports error "Sorry, but you do not currently have permissions to do that"

  @javascript
  Scenario: Confirmation prevents the notice from returning
    Given the following "activities" exist:
      | activity | name   | course | idnumber | timeopen        |
      | quiz     | Quiz 1 | C1     | quiz1    | ## tomorrow ## |
    And I log in as "admin"
    And I visit "/local/examnotice/admin/manage.php"
    And I expand all fieldsets
    And I set the field "Modal title" to "Custom exam notice"
    And I set the field "Enable plugin" to "1"
    And I press "Save changes"
    And I log out
    And I log in as "student1"
    When I am on "Course 1" course homepage
    Then I should see "Custom exam notice" in the "#examNoticeModal" "css_element"
    And I click on "#examNoticeConfirm" "css_element"
    And "#examNoticeModal" "css_element" should not be visible
    And I reload the page
    And "#examNoticeModal" "css_element" should not exist

  @javascript
  Scenario: Dismissal shows the notice again on reload
    Given the following "activities" exist:
      | activity | name   | course | idnumber | timeopen        |
      | quiz     | Quiz 1 | C1     | quiz1    | ## tomorrow ## |
    And I log in as "admin"
    And I visit "/local/examnotice/admin/manage.php"
    And I expand all fieldsets
    And I set the field "Modal title" to "Custom exam notice"
    And I set the field "Enable plugin" to "1"
    And I press "Save changes"
    And I log out
    And I log in as "student1"
    When I am on "Course 1" course homepage
    Then I should see "Custom exam notice" in the "#examNoticeModal" "css_element"
    And I click on "#examNoticeDismiss" "css_element"
    And "#examNoticeModal" "css_element" should not be visible
    And I reload the page
    And I should see "Custom exam notice" in the "#examNoticeModal" "css_element"
