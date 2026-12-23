# Upgrading

Notes for administrators and developers. Changes for users are in [CHANGELOG.md](CHANGELOG.md).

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
