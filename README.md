# Kenda engine

The companion plugin of the [Kenda theme](https://github.com/Nexterday/moodle-theme_kenda) for Moodle. A hobby project,
inspired by watching a little kid navigate a Moodle LMS.

**Status:** development version 0.8.0, not ready for production.

![Page with the presets](docs/screenshots/presets.png)

## What it does

- **Presets.** Colours, corners, words, navigation and course defaults for a kind of institution: university, medicine and
  labs, company, or school and bootcamp.
- **Categories with their own look.** A faculty or department can use its own preset. Courses in subcategories follow the
  nearest category that has one.
- **Links of your own.** Add pages to the navigation of the theme or to the bar at the top, for everybody or only for some roles,
  cohorts or values of a profile field.
- **Inbox.** One list of what is overdue, what is due in the next 30 days and which notifications are new. Put something off, and
  it comes back in time: a day before it is due at the latest.
- **Pinned pages.** Everybody can keep up to ten pages at hand in the navigation, and sort them on the page of the inbox.
- **Simple view for some.** Give Simple view of the theme to the courses of some categories or to the members of some cohorts.
- **Import and export.** Move a preset to another site as a JSON file. Files are checked before anything is saved.
- **Nothing from outside.** No external fonts, scripts or services.

In this version, the theme shows the colours, corners and navigation of a preset and its name for "My courses", and starts
courses with its layout. The other words are stored, but not used yet.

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
- Colours and corners in the settings of the theme win over the preset.

## Changing the navigation

**Site administration > Appearance > Kenda navigation**

- Links appear after the entries of the preset, in the space you choose: learning, teaching or administration.
- **Bar at the top** puts a link after the custom menu of Moodle. There, a link can go into the list of another one. The link above a
  list only opens the list, so put everything that people need into it. On small screens, the menu button has all of them.
- Visitors only see links in the bar at the top, and only those without conditions. Exams do not show any links.
- **Open in a new tab** adds a hint for everybody, also for people who use a screen reader.
- Everything you fill in under **Who sees the link** has to be true for a person. With several roles or cohorts, one of them is
  enough. A role counts if the person has it anywhere on the site.
- A hidden link is not a locked door. The page it leads to decides who may open it.
- A site can have up to 100 links.

## Giving Simple view to some people

**Site administration > Appearance > Kenda Simple view**

- **Categories** count for their courses and for the categories below them. The dashboard follows if all courses of a person are in
  these categories.
- **Cohorts** count on all pages.
- It is only for people who learn. Those who teach a course keep the full navigation there.
- To use it on the whole site, turn it on in the settings of the theme.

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
| `local/kenda:managenavigation` | Add, change and delete links in the navigation; choose who gets Simple view | Manager |
| `local/kenda:publish` | Reserved for publishing drafts | Manager |
| `local/kenda:viewtelemetry` | Reserved for the teaching overview | Manager, teacher, non-editing teacher |
| `local/kenda:managepins` | Pin pages and put off things in the inbox | Authenticated user |

## Web services

| Function | Purpose |
| --- | --- |
| `local_kenda_apply_preset` | Uses a preset for the site or for a category |
| `local_kenda_toggle_pin` | Pins a page for the current person, or removes the pin |

## Privacy

The plugin stores the pages that a person pinned and the things in the inbox that they put off, with their titles. They are
exported and deleted with the data of the person. There is also a table for saved versions of the configuration, which later
versions will use; they stay without the name when a person is deleted.

## Roadmap

- Overviews for students, teachers and administrators
- A studio to edit presets and navigation, with drafts and rollback

## Contributing and support

See [CONTRIBUTING.md](CONTRIBUTING.md) and [SUPPORT.md](SUPPORT.md). Report security problems as described in
[SECURITY.md](SECURITY.md).

## License

Copyright 2026 [Nexterday](https://github.com/Nexterday). GNU GPL v3 or later, see [LICENSE](LICENSE).
Use at your own risk.
