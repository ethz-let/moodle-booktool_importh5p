# Moodle plugins directory listing (draft)

Not part of the release ZIP (`export-ignore`). This is the text for the plugin's page in
the Moodle plugins directory, written for administrators and teachers rather than
developers.

## Short summary (<= 255 characters)

Move a book's H5P to Moodle. Reads a ZIP of exported .h5p files and puts each H5P back
into the right book chapter, replacing WordPress and Pressbooks shortcodes, embeds and
export notices. Dry run first. Moodle 4.5 to 5.3.

## Full description

When a book is moved into Moodle from WordPress or Pressbooks, the chapter text usually
comes across with the book's own import, but the interactive H5P does not: chapters are
left with a shortcode like `[h5p id="42"]`, an embed pointing back to the old site, or a
notice that the interactive element was left out. The H5P can be exported from the old
site as a set of .h5p files.

This tool joins the two. It reads the exported .h5p files, finds every place in the
chapters that referred to an H5P, and puts the real H5P back, stored in Moodle and shown
by the standard Display H5P filter.

### What it does

- Detects the `[h5p]` shortcode, the WordPress embed iframe, the rendered content block,
  and the Pressbooks "interactive content excluded" notice.
- Shows a dry run first: for every place, whether the file is ready, missing, duplicated,
  from another source book, an unusable package, or in need of a content type the current
  user may not install. The dry run changes nothing.
- Stores files either as one shared item in the course content bank (used by every
  chapter that needs it) or as a copy in each chapter.
- Only a user allowed to manage H5P content types can install a new content type during
  an import; others are told, and the rest of the import still runs.
- Works in short steps in the browser and shows with which chapter an interrupted import
  goes on. Large books and many books at once can be imported on the command line.

### Roles and permissions

The import is available to editing teachers and managers in a course, through the
capability `booktool/importh5p:import`. Students never see it.

### Privacy

The plugin stores no personal data of its own. The H5P files become normal book and
content bank files, owned by the user who runs the import.

### Setup

Install into the book tool directory, complete the upgrade, and make sure the
Display H5P filter is enabled. Then open a book, choose Import H5P, upload the ZIP, run
the dry run, and import.

## Suggested directory tags

h5p, book, import, pressbooks, wordpress, migration, content bank, interactive content
