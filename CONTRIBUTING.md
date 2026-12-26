# Contributing

Thanks for wanting to help. Bug reports, ideas and pull requests are all welcome.

## Reporting bugs and asking for features

Open an issue using one of the templates. For bugs, the Moodle version, the plugin version and the steps to reproduce
make a big difference.

## Pull requests

1. Fork the repository and create a branch from `main`, for example `fix/preset-import` or `feature/pins`.
2. Keep the change focused on one thing.
3. Follow the [Moodle coding style](https://moodledev.io/general/development/policies/codingstyle). Language strings go in
   `lang/en/local_kenda.php`, in alphabetical order.
4. Add or update PHPUnit or Behat tests for what you changed.
5. After a change to a file in `presets/`, add an upgrade step that calls `preset_manager::sync_builtin()`.
6. Update `CHANGELOG.md`, and `UPGRADING.md` if you change an API or the database.
7. Open one pull request per change against `main`, with a descriptive title, and describe what it changes and how you
   tested it.

Only the repository owner merges pull requests (squash), once CI passes.

GitHub Actions runs moodle-plugin-ci on every pull request (code style, PHPDoc, Mustache, Grunt, PHPUnit and Behat on
Moodle 5.0 to 5.3 and Moodle main). Please make sure it passes; you can run the same checks locally with
[moodle-plugin-ci](https://moodlehq.github.io/moodle-plugin-ci/).

## Running the tests locally

From your Moodle root, after setting up PHPUnit and Behat as described on moodledev.io:

```
vendor/bin/phpunit --testsuite local_kenda_testsuite
php admin/tool/behat/cli/run.php --tags=@local_kenda
```

The theme `theme_kenda` has to be installed as well.

## Code of conduct

Everyone taking part is expected to follow the [code of conduct](CODE_OF_CONDUCT.md).

What to try by hand is in the [test plan](docs/TEST_PLAN.md). Every fixed bug adds or changes a case there.

## License

By contributing you agree that your work is released under the GNU GPL v3 or later, like the rest of the plugin.
