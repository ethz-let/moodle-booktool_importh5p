# Changelog

All notable changes to this plugin are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project uses the
Moodle release numbering in `version.php`.

## [Unreleased]

## [0.9.1] - 2026-12-30

### Added
- The page imports in steps of about 20 seconds, so that a web server does not give up on
  a large book. After each step it shows what is done and offers to go on.
- The dry run shows how far an earlier import came and with which chapter the next one
  goes on, also after a crash or a closed browser.
- The page recommends the command line for large imports and names the number the script
  needs. The script shows its progress in text format.
- Scripts in `tests/trial` that create the data of the trial in `docs/TEST_PLAN.md`.

### Changed
- H5P files are unpacked during the import instead of at the first visit. When a whole
  class opened a new chapter at once, Moodle showed an error to some of them.
- Places that need attention come first in the report, and the buttons are above it.
- An import no longer blocks the other windows of the same person.

### Fixed
- Pressbooks notices from several chapters of one book were taken for several source
  books, and most of them were not imported.
- The dry run no longer unpacks files of the content bank, which wrote to the database.
- Imports into several books of a course at the same time could add a file to the content
  bank more than once, or stop with an error.
- Content types that the import has just installed were still listed as missing.
- Files that a chapter shows already were listed as files that no chapter asks for.
- JSON and CSV output stay valid when developer messages are switched on.

## [0.9.0] - 2026-12-27

First public pre-release.

### Added
- Import tool for the Moodle book activity that reads a ZIP of exported `.h5p`
  files and puts each H5P back into the chapter it belongs to.
- Detection of H5P in chapter text written by WordPress or Pressbooks: the
  `[h5p]` shortcode, the embed iframe with its resizer script, the rendered
  content block, and the "interactive content excluded" notice of an export.
- Dry run that reports, per place, whether the file is ready, missing,
  duplicated, from another source book, an unusable package, or needs a content
  type the current user may not install. The dry run writes nothing.
- Two storage modes: a single shared item in the course content bank that every
  chapter refers to (default), or a copy of the file in each chapter.
- Command line importer (`cli/import.php`) with text, CSV and JSON output and a
  separate `--execute` switch, for bulk migrations.
- Capability `booktool/importh5p:import`, privacy provider (stores no personal
  data), and English language strings.

[Unreleased]: https://github.com/ethz-let/moodle-booktool_importh5p/compare/v0.9.1...HEAD
[0.9.1]: https://github.com/ethz-let/moodle-booktool_importh5p/compare/v0.9.0...v0.9.1
[0.9.0]: https://github.com/ethz-let/moodle-booktool_importh5p/releases/tag/v0.9.0
