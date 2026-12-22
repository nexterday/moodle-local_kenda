# Kenda engine

The companion plugin of the [Kenda theme](https://github.com/Nexterday/moodle-theme_kenda) for Moodle. A hobby project,
inspired by watching a little kid navigate a Moodle LMS.

**Status:** development version 0.1.0, not ready for production.

![Page with the presets](docs/screenshots/presets.png)

## What it does

- **Presets.** Colours, corners, words, navigation and course defaults for a kind of institution: university, medicine and
  labs, company, or school and bootcamp.
- **Categories with their own look.** A faculty or department can use its own preset. Courses in subcategories follow the
  nearest category that has one.
- **Import and export.** Move a preset to another site as a JSON file. Files are checked before anything is saved.
- **Nothing from outside.** No external fonts, scripts or services.

In this version, the theme shows the colours and corners of a preset. Its words, navigation and course defaults are stored,
but not shown yet.

## Requirements

- Moodle 5.0 to 5.3
- PHP 8.2 or later, as required by your Moodle version
- The Kenda theme (`theme_kenda`)

## Installation

1. Install the Kenda theme.
2. Copy this plugin to `local/kenda` (`public/local/kenda` in Moodle 5.1 and later).
3. Open **Site administration > Notifications** and follow the steps.

## Choosing a preset

**Site administration > Appearance > Kenda presets**

- **Use on this site** changes the look of the whole site.
- **Apply to category** gives a category its own preset. Kenda's own elements use its colours; buttons and links in the
  content keep the colours of the site.
- Colours and corners in the settings of the theme win over the preset of the site.

## Preset files

Export a preset to get a complete example. Only `schema`, `shortname` and `name` are required:

```json
{
    "schema": 1,
    "shortname": "music",
    "name": "Music school",
    "terminology": {"course": "Lesson"},
    "tokens": {"primary": "#9d174d", "accent": "#0284c7", "radius": 4}
}
```

Colours need six digits, and the radius is a number of pixels from 0 to 32. Settings that Kenda does not know are refused.

## Capabilities

| Capability | Allows to | Default roles |
| --- | --- | --- |
| `local/kenda:managepresets` | Choose, import and delete presets; also in a single category through the web service | Manager |
| `local/kenda:managenavigation` | Reserved for the navigation editor | Manager |
| `local/kenda:publish` | Reserved for publishing drafts | Manager |
| `local/kenda:viewtelemetry` | Reserved for the teaching overview | Manager, teacher, non-editing teacher |
| `local/kenda:managepins` | Reserved for pinned pages | Authenticated user |

## Web services

| Function | Purpose |
| --- | --- |
| `local_kenda_apply_preset` | Uses a preset for the site or for a category |

## Privacy

The plugin has tables for pinned pages and for saved versions of the configuration, which later versions will use. The
privacy provider already covers them. Pins are deleted with the person, saved versions stay without the name.

## Roadmap

- Navigation, pins and an inbox in the shell of the theme
- Overviews for students, teachers and administrators
- A studio to edit presets and navigation, with drafts and rollback

## Contributing and support

See [CONTRIBUTING.md](CONTRIBUTING.md) and [SUPPORT.md](SUPPORT.md). Report security problems as described in
[SECURITY.md](SECURITY.md).

## License

Copyright 2026 [Nexterday](https://github.com/Nexterday). GNU GPL v3 or later, see [LICENSE](LICENSE).
Use at your own risk.
