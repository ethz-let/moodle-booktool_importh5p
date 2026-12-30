@mod @mod_book @booktool @booktool_importh5p @_file_upload
Feature: Bring exported H5P back into the chapters of a book
  In order to move a book from another site without embedding each H5P by hand
  As a teacher
  I see first what fits, and import it then

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | ada      | Ada       | Meier    |
      | ben      | Ben       | Huber    |
    And the following "courses" exist:
      | fullname  | shortname |
      | Biology 1 | BIO1      |
    And the following "course enrolments" exist:
      | user | course | role           |
      | ada  | BIO1   | editingteacher |
      | ben  | BIO1   | student        |
    And the following "activities" exist:
      | activity | name       | course | idnumber |
      | book     | Cell atlas | BIO1   | atlas    |
    And the following "mod_book > chapters" exist:
      | book       | title     | content                                      | pagenum |
      | Cell atlas | The cell  | <p>Look closely.</p><p>[h5p id="42"]</p>     | 1       |
      | Cell atlas | The tissue | <p>Practise: [h5p id="43"]</p>              | 2       |
    And the "displayh5p" filter is "on"

  @javascript
  Scenario: The dry run changes nothing and names what is missing
    Given I am on the "Cell atlas" "book activity" page logged in as ada
    When I navigate to "Import H5P" in current page administration
    And I upload "mod/book/tool/importh5p/tests/fixtures/atlas.zip" file to "ZIP file with the H5P files" filemanager
    And I press "Start dry run"
    Then I should see "Dry run: nothing has been changed"
    And I should see "Content type is missing" in the "The cell" "table_row"
    And I should see "File is missing" in the "The tissue" "table_row"
    And I should see "H5P.AtlasTest 1.0"
    And "Import 1 H5P" "button" should not exist
    And I am on the "Cell atlas" "book activity" page
    And I should see "[h5p id=\"42\"]"

  @javascript
  Scenario: An administrator imports, and a student works with the H5P
    Given I am on the "Cell atlas" "book activity" page logged in as admin
    And I navigate to "Import H5P" in current page administration
    And I upload "mod/book/tool/importh5p/tests/fixtures/atlas.zip" file to "ZIP file with the H5P files" filemanager
    And I press "Start dry run"
    And I should see "Ready, installs content types" in the "The cell" "table_row"
    When I press "Import 1 H5P"
    Then I should see "Import finished"
    And I should see "Imported" in the "The cell" "table_row"
    And I should see "File is missing" in the "The tissue" "table_row"
    # The same ZIP file again shows how far the import came.
    And I am on the "Cell atlas" "book activity" page
    And I navigate to "Import H5P" in current page administration
    And I upload "mod/book/tool/importh5p/tests/fixtures/atlas.zip" file to "ZIP file with the H5P files" filemanager
    And I press "Start dry run"
    And I should see "Imported earlier: 1 H5P of this ZIP file in 1 chapters. The last of these chapters: The cell"
    And I should not see "The import goes on with"
    And I am on the "Cell atlas" "book activity" page logged in as ben
    And I should see "Look closely."
    And I should not see "[h5p"
    And "iframe.h5p-iframe" "css_element" should exist

  Scenario: A student is not offered the import
    When I am on the "Cell atlas" "book activity" page logged in as ben
    Then I should not see "Import H5P"

  @javascript @accessibility
  Scenario: The report can be used by everybody
    Given I am on the "Cell atlas" "book activity" page logged in as ada
    And I navigate to "Import H5P" in current page administration
    When I upload "mod/book/tool/importh5p/tests/fixtures/atlas.zip" file to "ZIP file with the H5P files" filemanager
    And I press "Start dry run"
    Then the ".booktool-importh5p" "css_element" should meet accessibility standards
