# Preparing the export ZIP

This tool imports H5P into the chapters of a Moodle book from a ZIP of `.h5p` files.
This page is for the person who exports the H5P from the source system (for example a
WordPress or Pressbooks site).

## What the ZIP must contain

One `.h5p` file for each H5P that appears in the book, plus, optionally, a
`manifest.json` that maps each H5P id to its file. Folders inside the ZIP are allowed;
the tool looks at every `.h5p` it finds.

## How the tool matches a file to a place in the text

Each reference in a chapter carries the H5P id (for example `[h5p id="42"]`, or an embed
URL ending in `id=42`, or a rendered block with `data-content-id="42"`). The tool finds
the file for that id in one of two ways.

### By file name (simplest)

Name each file so that it ends with the id before the extension:

    parts-of-a-cell-42.h5p
    the-water-cycle-57.h5p

The trailing number is the id. The text before it is kept as a readable name. A file with
no number is only used if a reference gives a `slug` name that matches the text.

### By manifest

If the ids are not in the file names, add a `manifest.json` at the top of the ZIP. It is a
JSON array; each entry has an `id` and either a `file` (a path inside the ZIP) or a `url`
(the address the file was exported from, from which the tool takes the file name):

    [
      { "id": 42, "file": "exports/parts-of-a-cell.h5p" },
      { "id": 57, "url": "https://books.example.org/bio/wp-content/uploads/h5p/exports/water-57.h5p" }
    ]

An id listed in the manifest but missing its file is reported in the dry run as missing,
so you can see exactly what did not export and re-export it.

## WordPress and Pressbooks notes

- The H5P plugin can export each content as a `.h5p` file from its content list. The
  export file name usually already ends with the id.
- A bulk list of a site's H5P is available at `/wp-json/h5p/v1/all`. It returns the id and
  the export URL of each H5P. Note that this list can include content whose export file
  has not been generated yet; generate or download each export before zipping.
- Ids are unique within one source book or site. If you merge exports from two different
  books into one ZIP, the same id can mean two different files; the tool reports that as a
  conflict so nothing wrong is imported.
