# Changelog

All notable changes to this plugin are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project uses the
Moodle release numbering in `version.php`.

## [Unreleased]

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

[Unreleased]: https://github.com/ethz-let/moodle-booktool_importh5p/compare/v0.9.0...HEAD
[0.9.0]: https://github.com/ethz-let/moodle-booktool_importh5p/releases/tag/v0.9.0
