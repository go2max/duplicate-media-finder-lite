# Contributing

Thanks for helping. Please keep the plugin's core promise: it must stay read-only with respect to media.

1. Fork and branch.
2. Follow WordPress PHP coding standards; keep comments plain and explain the why.
3. Run `php -l` on changed files and `php tests/run.php` (or `phpunit`).
4. Add tests for changes to `DMF_Files` or `DMF_Report` (both are plain PHP, no WordPress needed). CI runs lint and PHPUnit on PHP 7.4, 8.1 and 8.3.
5. Open a pull request describing what and why. Small, focused changes are easiest to review.

Bug reports: include WordPress/PHP versions, library size, and steps to reproduce. Never paste private data.
