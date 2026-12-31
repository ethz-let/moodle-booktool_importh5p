# Import H5P into book

A tool for the Moodle book activity (`booktool_importh5p`). It takes the H5P files exported from a WordPress or Pressbooks site and puts
each one back into the chapter it came from.

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/table-facts-dark.svg"><img src="docs/images/table-facts-light.svg" width="100%" alt="Facts. Version 0.9.1, a pre-release. It runs on Moodle 4.5 to 5.3 with PHP 8.1 or later. The source is a ZIP file of H5P files exported from WordPress or Pressbooks. It is maintained by ETH Zurich. The licence is GNU GPL v3 or later."></picture>

> This is a pre-release. Try it on a copy of your site before you use it on books that matter.

When a book moves from WordPress or Pressbooks to Moodle, the text usually arrives through "Import chapters" of the book. The H5P does
not. A chapter then contains a shortcode, an embed that points back to the old site, or a notice that an interactive element was left
out. This tool finds these places and fills them from a ZIP file with the exported H5P.

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/figure-1-dark.svg"><img src="docs/images/figure-1-light.svg" width="100%" alt="Figure 1. Three places in one chapter. The shortcode for H5P 42 is replaced with the H5P Cell structure from the file cell-structure-42.h5p. The embed code for H5P 57 is replaced with the H5P The water cycle from the file the-water-cycle-57.h5p. For H5P 113 there is no file in the ZIP. This place is reported and stays as it was, and can be imported later with a complete ZIP file."></picture>

*Figure 1. Example of one chapter. A reference is replaced only when its file is in the ZIP. Everything else stays as it was.*

## 1 Find your page

| Your role | Start here |
|---|---|
| Exporting the H5P from the old site | [Preparing the export ZIP](docs/package-format.md) |
| Teaching, with one book | [Importing a book](#3-importing-a-book) |
| Administration, with many or large books | [Installation](#2-installation), then the [command line](docs/command-line.md) |
| Testing | [Test plan](docs/TEST_PLAN.md) |

## 2 Installation

1. Copy the plugin into the book tools of your Moodle. The folder must be named `importh5p`.
   - Moodle 5.1 and later: `public/mod/book/tool/importh5p`
   - Moodle 4.5 and 5.0: `mod/book/tool/importh5p`
2. Visit **Site administration** and complete the upgrade, or run `php admin/cli/upgrade.php`.
3. Check that the filter **Display H5P** is switched on. It shows the H5P in the chapters.

The book activity and the filter are part of Moodle. No other plugin is required.

## 3 Importing a book

1. Put the exported `.h5p` files of the book into one ZIP file. Each file name should end with the number of the H5P, for example
   `cell-structure-42.h5p`. If it does not, add a [list of numbers and files](docs/package-format.md#by-manifest).
2. Open the book in Moodle and choose **Import H5P** from its menu.
3. Upload the ZIP file, choose where to store the files, and start the dry run.
4. Read the report. If it looks right, start the import, then open the book and check the H5P.

The files can be stored in two ways. In the content bank of the course, each H5P is stored once, and all chapters that show it refer to
it. This is the default. The other way is an independent copy in each chapter.

## 4 What the dry run tells you

The dry run changes nothing. It lists every place in the book, those that need attention first.

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/table-dry-run-dark.svg"><img src="docs/images/table-dry-run-light.svg" width="100%" alt="Results of the dry run. Ready: the file will be imported. File is missing: the ZIP has no file with this number, so export it again. Several files with this number: remove the wrong file from the ZIP. File is damaged: it is not a usable H5P file, so export it again. From another source book: import it with the ZIP file of that book and its address. Content type is missing: ask somebody who may install H5P content types to do the import."></picture>

Two results are rare. A content type may be switched off on the site, or a reference may have neither a number nor a known short name.
Such places are left alone as well.

![The dry run lists every place and names what needs attention](docs/screenshots/dry-run.png)

## 5 Large books and interruptions

- The page works in steps of about 20 seconds, with a button to go on after each of them.
- If the browser is closed or the server stops, start again with the same ZIP file. Only what is left is imported.
- If somebody edits the book between the dry run and the import, nothing is written. The tool asks for a new dry run.
- Above about 200 places, or when the ZIP file is larger than the upload limit of the site, use the
  [command line](docs/command-line.md). It can also import many books in one run.

![After a step the page shows where the import goes on](docs/screenshots/continue.png)

## 6 Who may do what

- Teachers with editing rights and managers may import. Other teachers and students do not see the tool.
- A new content type is program code that runs for every user of the site. It is installed only if the person importing has the right to
  manage H5P content types. For everybody else the place is reported, and the rest of the import continues.

Please report vulnerabilities privately, as described in [SECURITY.md](SECURITY.md).

## 7 Known restrictions

- H5P is imported into chapters of a book only, not into other activities. It is not converted between versions.
- Files are matched by the number of the H5P. Without numbers in the file names and without a list, the tool cannot tell which file
  belongs where.
- The numbers start again in every source book. Use one ZIP file for each source book.
- The import needs a ZIP file. Importing directly from a running site through its H5P web service is planned, as is a report across
  several books of a course.

## 8 Verification

| Version 0.9.1 | Result |
|---|---|
| Unit tests | 60 tests, 181 checks, on Moodle 4.5 with MariaDB and Moodle 5.3 with PostgreSQL, PHP 8.3 |
| Browser tests | 4 scenarios, 61 steps in Chrome on Moodle 4.5 and 5.3, one of them for accessibility |
| Trial with realistic data | Books with 40 chapters and 120 places, 110 H5P files of 8 content types, 100 MB; every role, both ways to store files, backup and restore |
| Large book | 200 chapters, 1,600 places, 1,000 files: 45 to 47 seconds on the command line, or three steps on the page |
| A class at once | 45 students open a new chapter with 3 H5P at the same moment: all 135 H5P shown |
| Interruptions | Import killed on the server, browser closed during a step, several imports at once: the second run does the rest |
| Security | Refused access for each role, wrong session key, damaged and hostile files, content types without the right to install them |

The trial was not repeated on Moodle 5.0 to 5.2, where only the automatic tests run. Also not tested: browsers other than Chrome,
themes other than Boost, and an export from a real WordPress site. There was no outside audit. The figures do not replace a trial on
your own site. The [test plan](docs/TEST_PLAN.md) explains how to repeat the tests.

## 9 Credits

Developed at ETH Zurich. Copyright 2027 ETH Zurich.

Use at your own risk.

This program is free software: you can redistribute it and/or modify it under the terms
of the GNU General Public License as published by the Free Software Foundation, either
version 3 of the License, or (at your option) any later version. See `LICENSE`.

| State of the project | |
|---|---|
| Automatic checks | [![Moodle Plugin CI](https://github.com/ethz-let/moodle-booktool_importh5p/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/ethz-let/moodle-booktool_importh5p/actions/workflows/ci.yml?query=branch%3Amain) on Moodle 4.5 to 5.3, PostgreSQL and MariaDB |
| Changes | [CHANGELOG.md](CHANGELOG.md), [UPGRADING.md](UPGRADING.md) |
| Questions and contributions | [SUPPORT.md](SUPPORT.md), [CONTRIBUTING.md](CONTRIBUTING.md) |
