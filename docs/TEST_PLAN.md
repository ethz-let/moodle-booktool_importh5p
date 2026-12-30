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
- [ ] TP-21 Pressbooks notices: a book whose notices link to several chapters of the same
      source book. They count as one source, and none is marked "from another source book".
- [ ] TP-22 Large book: with more than 200 places to fill, the dry run recommends the
      command line and names the number of the book. The import stops after about 20 seconds
      with "Not finished yet", the last finished chapter and the next one. Go on with the
      button until "Import finished".
- [ ] TP-23 Start the import and use another window of the same person meanwhile. It is not
      blocked. Open another H5P afterwards: no messages about the import appear there.
- [ ] TP-24 Command line with developer debugging switched on: the output of
      `--format=json` is valid JSON, also at the second run of the same import.
- [ ] TP-20 Backup the course, restore it, and confirm the imported H5P still renders in
      the restored book.

Failures and access:

- [ ] TP-30 Upload something that is not a ZIP, an empty ZIP, and a ZIP with a broken
      manifest: each is refused with a clear message, nothing is written.
- [ ] TP-31 A non-editing teacher and a student cannot reach the import page (direct URL
      is refused).
- [ ] TP-32 Submit the import without a valid session key: it is refused.

- [ ] TP-33 Close the browser during a step. Start again at once: the page says that another
      import is running, or shows the dry run after the step has ended. It names the
      chapter to go on with, and the import finishes.
- [ ] TP-34 Kill a command line import (`kill -9`) after some chapters. The finished
      chapters show their H5P, the others are unchanged. The next run does the rest and
      removes the temporary files.
- [ ] TP-35 Start three imports into the same book at once. One imports, the others say that
      another import is running.
- [ ] TP-36 Start imports of the same ZIP into four books of a course at once. All books are
      complete, and each file is in the content bank once.
- [ ] TP-37 Start the same dry run with an H5P that is in the content bank and was never
      opened. The table `h5p` has no new row.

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

### Data

`tests/trial/seed.php` creates the course, the people and the package. It refuses to run
unless developer debugging is on, and it must only be used on a test site:

    php mod/book/tool/importh5p/tests/trial/seed.php --out=/full/path --password=...

| What | Size |
|---|---|
| People | 1 teacher and 1 non-editing teacher or more, 45 students, 4 separate groups |
| Books | 3, each with 40 chapters and 120 places in all forms of reference; the last chapter is hidden |
| Package | 110 H5P files of 8 content types made from the files Moodle uses for its own tests, some with a photo of several megabytes, about 90 MB |
| Faults | 108 twice with different content, 111 damaged, 112 without a description, 113 missing |
| Names | `<b>Ann</b>`, `Ann & Bob "quoted"`, `=1+1`, `p<0.05 & "n"`, Japanese, German, a very long title |

### Steps

- [ ] TP-40 Dry run of the first book: 120 places, all but the places of the four faults can
      be imported, and the faults come first in the list.
- [ ] TP-41 Import it into the content bank on the command line, the second book as copies.
      Repeat both: nothing changes.
- [ ] TP-42 Import the third book on the page as the teacher, with a double click on the
      button. It is imported once.
- [ ] TP-43 Read the book as a student: every H5P appears, no shortcode is left except for
      the faults.
- [ ] TP-44 A whole class opens a chapter nobody has seen yet. Every H5P has to appear:

      php mod/book/tool/importh5p/tests/trial/class.php --cmid=... --chapter=25 \
          --people=student%d-... --password=...

- [ ] TP-45 Back up the course and restore it as a new one. All H5P appear in both.
- [ ] TP-46 Look at the dry run, the pause between steps and the result at 390, 768, 1366
      and 1920 pixels, in light and in dark mode.

A trial is passed when no place is lost or filled twice, no page shows an error, and the
dry run takes less than 5 seconds.

### Figures

Version 0.9.1, 30 December 2026, Docker on a laptop with 10 cores, Moodle 4.5 with MariaDB
and Moodle 5.3 with PostgreSQL.

| What | Moodle 4.5 | Moodle 5.3 |
|---|---|---|
| Dry run, 120 places, 100 MB | 0.8 s | 0.8 s |
| Import of 116 places, content bank | 15 s | 16 s |
| Import of 116 places, copies | 14 s | 14 s |
| Import of 1,600 places in 200 chapters, command line | 45 s | 47 s |
| Highest memory use, 1,000 files | 56 MB | 60 MB |
| 45 students open a chapter with 3 H5P, slowest H5P | 3.1 s | 3.7 s |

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
