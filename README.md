<img src="pix/icon.svg" alt="" width="72" height="72">

# Import H5P into book

[![Moodle Plugin CI](https://github.com/ethz-let/moodle-booktool_importh5p/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/ethz-let/moodle-booktool_importh5p/actions/workflows/ci.yml?query=branch%3Amain)
![Moodle 4.5 to 5.3](https://img.shields.io/badge/Moodle-4.5%20to%205.3-f98012)
![PHP 8.1 or later](https://img.shields.io/badge/PHP-8.1%2B-777bb4)
![License: GPL v3 or later](https://img.shields.io/badge/license-GPL%20v3%2B-blue)

`booktool_importh5p` is a tool for the Moodle book activity. It takes a ZIP of H5P files
exported from another system, most often a WordPress or Pressbooks site, and puts each
H5P back into the chapter it came from, so a book that was moved to Moodle keeps its
interactive content.

[Background](#background) · [Features](#features) · [Requirements](#requirements) · [Installation](#installation) · [Use](#use) · [Package format](#package-format) · [Quality](#quality) · [Documentation](#documentation)

> **Status:** version 0.9.1 is a pre-release. It was tested on Moodle 4.5 and 5.3 with
> automatic tests and a trial with realistic data. Try it on a copy of your site before you use
> it on books that matter.

## Background

When a book is moved into Moodle from WordPress or Pressbooks, the text of each chapter
usually arrives through the book's own "Import chapters" tool, but the H5P does not: the
chapters are left with a shortcode such as `[h5p id="42"]`, an embed that points back to
the old site, or a notice that the interactive element was left out. The H5P itself can
be exported from the old site as a set of `.h5p` files.

This tool joins the two. It reads the exported `.h5p` files, finds every place in the
chapters that referred to an H5P, and replaces it with the real H5P stored in Moodle, as
a placeholder that the standard "Display H5P" filter renders.

![The dry run lists every place and names what needs attention](docs/screenshots/dry-run.png)

## Features

- **Finds every form of reference.** The `[h5p]` shortcode (including `slug` names), the
  WordPress embed iframe with its resizer script, the rendered content block with a
  `data-content-id`, and the "interactive content excluded" notice that Pressbooks
  writes into an export.
- **Dry run first.** Before anything is changed, a report lists each place and what will
  happen to it: ready, file missing, two files claim the same number, the file is not a
  usable package, it belongs to another source book, or it needs a content type that you
  are not allowed to install. The dry run writes nothing.
- **Two ways to store the files.** A single item in the course content bank that every
  chapter refers to, so one H5P used in several chapters is stored once (the default); or
  a copy of the file inside each chapter.
- **Respects who may install content types.** A new H5P library (which is code that runs
  for every user) is only installed during an import by someone who is allowed to manage
  H5P content types. Everyone else gets a clear note instead, and the rest of the import
  still runs.
- **Safe to repeat.** Running the import again imports only what is still open; a place
  that was already done is left alone, and an H5P already in the content bank is reused.
- **Goes on where it stopped.** The page imports in steps of about 20 seconds. After each
  step, and after an interruption, it shows what is done and with which chapter it goes on.
- **A command line importer** for bulk migrations, with text, CSV or JSON output and a
  separate switch to actually run.

## Requirements

| Moodle | PHP versions tested | Databases tested |
|---|---|---|
| 4.5 LTS | 8.3 | MariaDB |
| 5.3 LTS | 8.3 | PostgreSQL |

The continuous integration additionally runs the full range from Moodle 5.0 to 5.3 on
both PostgreSQL and MariaDB. The book activity and the "Display H5P" filter are part of
Moodle; no other plugin is required.

## Installation

Copy the plugin into the book tool directory of your Moodle:

- Moodle 5.1 and later: `public/mod/book/tool/importh5p`
- Moodle 4.5 and 5.0: `mod/book/tool/importh5p`

Then visit Site administration and complete the upgrade, or run
`php admin/cli/upgrade.php`. The folder inside the ZIP must be named `importh5p`.

## Use

1. Export the H5P from the source site as a set of `.h5p` files and put them in one ZIP.
   The file names should keep the H5P id, for example `cell-structure-42.h5p`, or the ZIP
   should contain a `manifest.json` that maps each id to its file (see below).
2. Open the book as a teacher, and choose **Import H5P** from the activity's menu.
3. Upload the ZIP and start the dry run. Read the report.
4. If it looks right, choose the storage and start the import. Open the book to check the
   H5P.

A large book needs several steps, with a button to go on after each of them. If the browser
is closed or the server stops, nothing is lost: start again with the same ZIP, and only what
is left is imported.

![After a step the page shows where the import goes on](docs/screenshots/continue.png)

The importer never changes a chapter that is not what the report showed you: if the book
was edited between the dry run and the import, nothing is written and you are asked to run
the dry run again.

### Page or command line

| Use the page | Use the command line |
|---|---|
| One book, up to about 200 places | Larger books, or many books at once |
| The ZIP can be uploaded | The ZIP is larger than the upload limit of the site |
| A teacher does it | An administrator with access to the server does it |

    php mod/book/tool/importh5p/cli/import.php --cmid=123 --package=/path/to/export.zip

Add `--execute` to perform the import; without it the command only reports. `--storage`
is `bank` or `chapter`, `--format` is `text`, `csv` or `json`, and `--user` imports with the
rights of that person. For many books, `--books` takes a CSV file with one line per book:
`cmid,package,source`. The number of a book is shown on its import page.

## Package format

The tool needs to know which `.h5p` file belongs to which reference in the text. It reads
the id in two ways:

- **From the file name.** A trailing number is taken as the H5P id, for example
  `parts-of-a-cell-42.h5p` is id 42. The rest becomes a readable name.
- **From a manifest.** If the ZIP contains `manifest.json`, it is a list of objects with
  an `id` and either a `file` (a path inside the ZIP) or a `url` (the export address, from
  which the file name is taken). Ids that have no file are reported as missing, so the
  person exporting can see what did not come through.

A short guide for the person who exports from the source system is in
`docs/package-format.md`.

## Quality

| What | How much (version 0.9.1) |
|---|---|
| Unit tests | 60 tests, 181 checks, on Moodle 4.5 (MariaDB) and Moodle 5.3 (PostgreSQL), PHP 8.3 |
| Browser tests | 4 scenarios, 61 steps in Chrome on Moodle 4.5 and 5.3, one of them for accessibility |
| Trial with realistic data | Books with 40 chapters and 120 places, 110 H5P files of 8 content types, 100 MB; every role, both ways to store files, backup and restore |
| Large book | 200 chapters, 1,600 places, 1,000 files: 45 to 47 seconds on the command line, or three steps on the page |
| A class at once | 45 students open a new chapter with 3 H5P at the same moment: all 135 H5P shown |
| Outages | Import killed on the server, browser closed during a step, several imports at once: the second run does the rest |
| Security tests | Refused access for each role, wrong session key, damaged and hostile files, content types without the right to install them |

Not tested: Moodle 5.0 to 5.2, other browsers than Chrome, exports from a real WordPress
site, and other themes than Boost. There was no outside audit. These numbers do not replace
a trial on your own site. How to repeat the tests: `docs/TEST_PLAN.md`.

## Documentation

- `docs/TEST_PLAN.md` — how to set up, run the automated tests, and work through the
  manual cases, including a trial on a real site.
- `docs/package-format.md` — how to prepare the export ZIP on the source system.

## Limitations

- The tool imports H5P into chapters of a book. It does not import H5P into other
  activities, and it does not convert H5P between versions.
- It matches references to files by the H5P id. If the export does not keep the id in the
  file name and has no manifest, the tool cannot tell which file is which.
- A reference whose file is not in the ZIP is reported and left as it was.

## Roadmap

- Import directly from a running source site through its H5P web service, in addition to
  a ZIP.
- A report across several books in a course.

## License

This program is free software: you can redistribute it and/or modify it under the terms
of the GNU General Public License as published by the Free Software Foundation, either
version 3 of the License, or (at your option) any later version. See `LICENSE`.

## Author

Developed at ETH Zurich. Copyright 2027 ETH Zurich.

Use at your own risk.
