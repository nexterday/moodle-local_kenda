# Upgrading

Notes for administrators and developers. Changes for users are in [CHANGELOG.md](CHANGELOG.md).

## 0.13.0

- Needs version 0.16.0 of the Kenda theme. Upgrade both together.
- Behat tests that press **Publish** or **Use on this site** with JavaScript have to confirm it.

## 0.12.0

- Needs version 0.15.0 of the Kenda theme. Upgrade both together.
- The preset `corporate` is now `enterprise`, and `k12_bootcamp` is now `school`. Use the new names with `local_kenda_apply_preset`.
- Sites with **School and bootcamp** get other words (subject instead of quest), another order in the navigation, and units instead of
  a board. To keep the old ones, export the preset before the upgrade and import it afterwards.

## 0.11.0

- Needs version 0.14.0 of the Kenda theme. Upgrade both together.
- The draft and the versions of the Studio are changed to the new switches, so that you can still publish them and go back.
- Files of presets without `features` still load, with the features as in the theme.

## 0.10.1

- Roles and web service accounts that change the preset of the site need `local/kenda:publish` in the system. Managers have it unless you
  took it away. Categories still only need `local/kenda:managepresets`.

## 0.10.0

- Needs version 0.13.0 of the Kenda theme. Upgrade both together.
- New field `lookjson` in `local_kenda_assignments`. Nothing changes on the site before somebody publishes something.
- `local/kenda:publish` has a meaning now: check who has it. `local/kenda:managepresets` in a category gives access to its look.
- The additions to the site administration are on. Switch them off in the Studio under **Additions**.
- The preset of the site that is chosen on its page or with `local_kenda_apply_preset` is kept as a version as well.
- The constants `QUIET_DAYS` and `MINIMUM` of the overview for teaching are now numbers of `local_kenda\local\start_rules`.

## 0.9.0

- Needs version 0.12.0 of the Kenda theme. Upgrade both together.
- The spaces for teaching and administration start on the dashboard. The setting **Next step on the dashboard** of the theme switches the
  overviews off.
- Check who has `local/kenda:viewtelemetry` before you upgrade. It shows people who were not in a course for ten days, or who did not hand
  in several assignments. The last access also follows `hiddenuserfields`.
- Names of cards under `decks` have changed: `streak` is `goal`, `compliance` is `deadlines`, `signoff` is `grading`, and
  `teamcompletion` is `coursehealth`. `competencies`, `certificates` and `cohortsync` are left out.
- Plugins with their own kind of work to grade can add it with `local_kenda\hook\collect_grading`. They check capabilities and groups
  themselves.

## 0.8.0

- Needs version 0.11.0 of the Kenda theme. Upgrade both together.
- `stage` and `exam.expandcanvas` in presets have no effect any more. Files that have them can still be imported.

## 0.7.0

- Needs version 0.10.0 of the Kenda theme. Upgrade both together.
- Courses that did not choose a layout start with the one of the preset. The setting of the theme and the choice of a course win.

## 0.6.0

- Needs version 0.9.0 of the Kenda theme. Upgrade both together.

## 0.5.0

- Needs version 0.6.0 of the Kenda theme. Upgrade both together.
- The presets for universities and for medicine show the inbox, those for companies and for schools do not. Export a preset and
  change `inbox` under `navigation.features` to choose something else.

## 0.4.0

- Needs version 0.5.0 of the Kenda theme. Upgrade both together.
- The preset for medicine and labs shows the remaining time in exams the way Moodle does.

## 0.3.0

- Needs version 0.4.0 of the Kenda theme. Upgrade both together.
- The activities under `stage` in the active preset now open in the focus view.

## 0.2.0

- Needs version 0.3.0 of the Kenda theme. Upgrade both together.
- The entries of the active preset now appear in the navigation. Check them before you upgrade a site with its own preset.

## 0.1.0

First development version, nothing to upgrade from. The format of presets, the database and the web service may still change
before 1.0.0.
