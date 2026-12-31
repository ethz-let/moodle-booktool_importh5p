# Importing on the command line

For administrators with access to the server. The command does the same as the page **Import H5P**, without steps and without an upload.

## Page or command line

| Use the page | Use the command line |
|---|---|
| One book, up to about 200 places | Larger books, or many books at once |
| The ZIP can be uploaded | The ZIP is larger than the upload limit of the site |
| A teacher does it | An administrator with access to the server does it |

## One book

Run the command from the Moodle folder, as the user of the web server. On Moodle 5.1 and later the path begins with `public/`.

    php mod/book/tool/importh5p/cli/import.php --cmid=123 --package=/path/to/export.zip

This is a dry run: it reports and changes nothing. Add `--execute` to import. The number of a book (`--cmid`) is shown on its import
page and in the address of the book. A later run with the same ZIP file imports only what is still open.

## Many books

`--books` takes a CSV file with one line for each book. The source is optional.

    cmid,package,source
    123,/data/biology.zip,https://books.example.org/biology/
    124,/data/chemistry.zip,

    php mod/book/tool/importh5p/cli/import.php --books=/data/books.csv

## Options

| Option | Meaning |
|---|---|
| `--cmid=ID` | Course module id of the book |
| `--package=PATH` | ZIP file with the H5P files, full path |
| `--source=ADDRESS` | Address of the source book. Needed when a chapter shows H5P from several books |
| `--books=PATH` | CSV file for many books |
| `--storage=WHERE` | `bank` (default) stores each H5P once in the content bank, `chapter` stores a copy in each chapter |
| `--user=USERNAME` | Import with the rights of this person. Default is the main administrator |
| `--format=FORMAT` | `text` (default), `csv` or `json` |
| `--execute` | Import. Without it nothing is changed |
| `--help` | Short help |

The exit status is 0 when all is fine, 2 when some places need attention, and 1 when an error occurred.

The main administrator may install content types. To keep to the rights of a teacher, name that person with `--user`.
