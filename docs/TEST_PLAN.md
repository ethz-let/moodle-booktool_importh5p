# Test plan

This plan lets someone who does not know the plugin repeat its tests, take over testing,
or trace a bug. Fill in the header in your own copy; the boxes in the repository stay
empty.

- Tester:
- Date:
- Plugin version:
- Moodle version / PHP / database:
- Browser:
- Site (URL or "local"):

## 1. Setup

1. A Moodle development site, 4.5 LTS or 5.0 to 5.3. The book activity and the
   "Display H5P" filter are part of Moodle; enable the filter under
   Site administration > Plugins > Filters.
2. Install the plugin into `mod/book/tool/importh5p` (4.5, 5.0) or
   `public/mod/book/tool/importh5p` (5.1+) and complete the upgrade.
3. Create a course, a book activity in it, and test users: an editing teacher, a
   non-editing teacher, and a student, all enrolled.
4. Test data for a quick run is built by the plugin's own test generator; for a real
   trial, see section 4.

## 2. Automated tests

Unit tests (run once; must end with an `OK` line and no skipped, risky or incomplete
tests):

    vendor/bin/phpunit --testsuite booktool_importh5p_testsuite \
        --fail-on-warning --fail-on-risky --fail-on-incomplete --fail-on-skipped

A single test:

    vendor/bin/phpunit --filter test_content_bank \
        mod/book/tool/importh5p/tests/importer_test.php

Static checks and browser tests through the Moodle Plugin CI tools:

    moodle-plugin-ci phpcs --max-warnings 0
    moodle-plugin-ci phpdoc --max-warnings 0
    moodle-plugin-ci grunt --max-lint-warnings 0
    moodle-plugin-ci behat --profile chrome

The repository's continuous integration runs all of the above on Moodle 4.5 and 5.0 to
5.3 and on PostgreSQL and MariaDB.

## 3. Manual cases

Smoke test (about 15 minutes):

- [ ] TP-01 As the editing teacher, open the book and find **Import H5P** in the activity
      menu. Upload a small ZIP and start the dry run. The report appears and the book is
      unchanged.
- [ ] TP-02 Start the import from the dry run. The chapters now show the H5P, and opening
      the book as a student renders them.
- [ ] TP-03 As the student, confirm there is no **Import H5P** entry.

Full cases, by workflow:

- [ ] TP-10 Dry run reports each state: a ready file, a missing file, two files with the
      same id (conflict), a file that is not a valid package (invalid), a reference with
      no id (noid), and an H5P needing a content type the teacher may not install
      (needs type). Nothing is written.
- [ ] TP-11 Import with content-bank storage. One H5P used in two chapters is stored once;
      both chapters point to the same content bank item.
- [ ] TP-12 Import with per-chapter storage. Each chapter holds its own copy; the content
      bank is untouched.
- [ ] TP-13 Repeat the import. Already-imported places are left alone; an H5P already in
      the content bank is reused, not duplicated.
- [ ] TP-14 Edit a chapter between the dry run and the import. The import writes nothing
      and asks for a new dry run.
- [ ] TP-15 As an administrator, import an H5P that needs a new content type. The type is
      installed and the H5P renders. As a teacher without that right, the same import
      reports "needs type" and installs nothing.
- [ ] TP-16 Reference forms: a chapter with the `[h5p]` shortcode, one with a WordPress
      embed iframe, one with a rendered block, and one with the Pressbooks "excluded"
      notice are all detected.
- [ ] TP-17 Awkward content: a course named "A & B", a chapter titled `<b>Ann</b>`, an
      H5P titled "p<0.05". The report shows the text correctly escaped and the import
      succeeds.
- [ ] TP-18 A ZIP whose files belong to a different source book: the dry run marks them
      "from another source book" and does not import them unless confirmed.
- [ ] TP-19 Command line: run `cli/import.php` without `--execute` (report only), then
      with it, then `--format=json` and `--format=csv`. The CSV does not let a title
      starting with `=` become a formula.
- [ ] TP-20 Backup the course, restore it, and confirm the imported H5P still renders in
      the restored book.

Failures and access:

- [ ] TP-30 Upload something that is not a ZIP, an empty ZIP, and a ZIP with a broken
      manifest: each is refused with a clear message, nothing is written.
- [ ] TP-31 A non-editing teacher and a student cannot reach the import page (direct URL
      is refused).
- [ ] TP-32 Submit the import without a valid session key: it is refused.

## 4. Real trial at scale

On a site with realistic data:

- One book of 30 or more chapters, with 100 or more H5P references across them, in a
  course with several groups and the three roles enrolled.
- Build the ZIP from real exports (mixed content types, some files several megabytes,
  Unicode in titles).
- As each role, work through the full flow: dry run, import (both storage modes on copies
  of the book), view as a student, back up and restore.
- Watch the PHP error log, the Moodle debugging output and the browser console. Count the
  requests one chapter page makes and consider a full class opening the book at once.
- Record size (chapters, references, file sizes), the time of a dry run and an import, and
  anything that had to be fixed.

Longer write-ups of a single trial go into `docs/TEST_REPORT.md` and name the case numbers
here.

## 5. Tracing a bug

- The dry run report names the state of every place; start there.
- Turn on developer debugging (Site administration > Development > Debugging).
- Check the browser console and network tab on the book page for H5P that does not render,
  and confirm the "Display H5P" filter is on.
- Look at the `files` table for the chapter's file area and the `contentbank_content`
  table for the course, to see what was stored and who owns it.

## Test helpers

The automated test data is built by `tests/generator/lib.php` (books, `.h5p` files and
ZIPs). It is the same generator the unit tests use, so a case can be reproduced in a test.
