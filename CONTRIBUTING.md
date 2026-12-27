# Contributing

Thank you for helping to improve this plugin.

## Reporting issues

Open an issue with the bug report or feature request template. For a bug, include the
Moodle and PHP version, the database, the exact steps, and any message from the dry run
or the server logs. `docs/TEST_PLAN.md` explains how to reproduce and trace a problem.

## Making changes

1. Branch from `main` with a descriptive name (`feature/...`, `fix/...`, `chore/...`).
2. Keep to the Moodle coding style. The continuous integration runs the full
   `moodle-plugin-ci` gate (`phplint`, `phpcs --max-warnings 0`, `phpmd`, `phpdoc`,
   `validate`, `savepoints`, `mustache`, `grunt`, `phpunit`, and Behat) on every
   supported Moodle version and on PostgreSQL and MariaDB. All of it must pass.
3. Add or update tests for the behaviour you change. Add a line to `CHANGELOG.md`, and
   to `UPGRADING.md` when an API or the database changes. New language strings go into
   `lang/en/booktool_importh5p.php` in alphabetical order.
4. Open a pull request against `main` and fill in the template.

## Running the tests locally

Use a Moodle development checkout with this plugin in `mod/book/tool/importh5p`
(or `public/mod/book/tool/importh5p` on Moodle 5.1 and later) and run the
`moodle-plugin-ci` commands, or the plugin's PHPUnit test suite:

    vendor/bin/phpunit --testsuite booktool_importh5p_testsuite

`docs/TEST_PLAN.md` lists the manual cases and the data to create for a trial on a real
site.
