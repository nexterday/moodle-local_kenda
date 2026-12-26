# Kenda engine

The companion plugin of the [Kenda theme](https://github.com/Nexterday/moodle-theme_kenda) for Moodle. A hobby project,
inspired by watching a little kid navigate a Moodle LMS.

> [!IMPORTANT]
> **Part of Kenda.** This plugin needs the theme. The blocks are optional:
>
> - **[Kenda theme](https://github.com/nexterday/moodle-theme_kenda)** (`theme_kenda`), required: the look, the dashboard, courses and navigation
> - **[Next step](https://github.com/nexterday/moodle-block_kenda_nextup)** (`block_kenda_nextup`): a block with what comes next in a course
> - **[Your teachers](https://github.com/nexterday/moodle-block_kenda_instructor)** (`block_kenda_instructor`): a block with the teachers, their office hours and a button to write to them
> - **[Quick links](https://github.com/nexterday/moodle-block_kenda_vault)** (`block_kenda_vault`): a block with links and icons

**Status:** development version 0.14.1, not ready for production.

![Page with the presets](docs/screenshots/presets.png)

## What it does

- **Presets.** Colours, corners, words, navigation and course defaults for a kind of institution: kids, school, university,
  training, enterprise, or medicine and labs.
- **Categories with their own look.** A faculty or department can use its own preset, colours, logo and layout for courses.
  Courses in subcategories follow the nearest category that has one.
- **Links of your own.** Add pages to the navigation of the theme or to the bar at the top, for everybody or only for some roles,
  cohorts or values of a profile field.
- **Overview for teaching.** The dashboard starts with the work to grade, then the people to check on, the steps where several people
  stopped, and how many were here this week.
- **One list of work to grade.** **To grade** has the assignments and quizzes of all your courses, the oldest first. One button opens
  the grading page of Moodle at the person who has waited longest.
- **Overview for administration.** The status checks of Moodle that need attention, and the additional plugins.
- **Inbox.** One list of what is overdue, what is due in the next 30 days and which notifications are new. Put something off, and
  it comes back in time: a day before it is due at the latest.
- **Pinned pages.** Everybody can keep up to ten pages at hand in the navigation, and sort them on the page of the inbox.
- **Simple view for some.** Give Simple view of the theme to the courses of some categories or to the members of some cohorts.
- **Kenda Studio.** Change the look, the start pages and the additions of Kenda in a draft. Look at the whole site with it, publish it
  when it is right, and go back to one of the last ten versions if it was not.
- **A clearer site administration.** It starts with the places that people need most. A button on every page of settings leaves only
  those that were changed, and a page lists all of them.
- **Import and export.** Move a preset to another site as a JSON file. Files are checked before anything is saved.
- **Nothing from outside.** No external fonts, scripts or services.

![Overview for teaching, with work to grade and people to check on](docs/screenshots/overview.png)

![Studio with a draft and a sample of the look](docs/screenshots/studio.png)

The pictures show a made-up school with made-up people.

The theme shows the colours, corners and navigation of a preset, and starts courses with its layout. The preset also chooses the
cards of the dashboard, unless the Studio does.

A preset has two words of its own: one for "My courses" in the navigation of Kenda, and one for the mark "Teacher" in discussions of a
forum. Everything else keeps the words of Moodle. To change those, use **Site administration > Language > Language customisation**.

## Requirements

- Moodle 5.0 to 5.3
- PHP 8.2 or later, as required by your Moodle version
- The Kenda theme (`theme_kenda`)

## Tested with

In December 2026, with automatic tests. "Not tested" does not mean that it fails, only that nobody has tried.

| | Tested | Not tested |
| --- | --- | --- |
| Moodle | 5.0.12 and 5.3.2 | 5.1, 5.2 |
| PHP | 8.3 | 8.2, 8.4 |
| Database | MariaDB 11.4, PostgreSQL 17 | MySQL |
| Browser | Firefox 162 with Moodle 5.3, Chromium 156 with Moodle 5.0 and 5.3, both on Linux | Safari, Edge, Chrome on Windows and macOS |
| Device | Windows of the size of a computer and of a phone | Real phones and tablets, the Moodle app |
| Size | Small test courses | Sites with thousands of courses or people |

## Quality

| What | How much (version 0.14.2) |
| --- | --- |
| Unit tests | 196 tests with up to 1,016 checks, on Moodle 5.0 and 5.3 with PostgreSQL |
| Browser tests | 27 scenarios with 544 steps in Chrome, on Moodle 5.0 and 5.3 |

Not tested: real phones, MySQL, and sites with thousands of courses. These numbers do not replace a trial on your own site. The [test plan](docs/TEST_PLAN.md) says how to repeat the tests.

## Installation

1. Install the Kenda theme.
2. Copy this plugin to `local/kenda` (`public/local/kenda` in Moodle 5.1 and later).
3. Open **Site administration > Notifications** and follow the steps.

## The Studio

**Site administration > Appearance > Kenda Studio**

- **Look**: preset, two colours, corners, letters and logo, with a sample beside the form. It says when a colour is hard to read, and can
  take the colour of the logo. Whatever is empty follows the preset.
- **Start pages**: the cards of the dashboard for learning, teaching and administration, and from when on something is worth a look.
- **Additions**: a switch for everything that Kenda adds to Moodle. These are the same settings as in the theme.
  A feature follows the preset until you decide something else.
- What you save is a draft, one for the whole site. Only the Studio and the preview show it. The preview is only for you, shows look,
  words, navigation and start pages, and ends with a button. It comes close: some shades only change when the draft is published.
- **Versions** keep the whole configuration: also categories, links of the navigation and Simple view, which are changed at once on their
  own pages. Going back brings back presets that were deleted since. The state before is kept as a version, too.
- After publishing, Moodle builds the stylesheet again. Until it is ready, usually within a minute, pages keep the old colours.

## Choosing a preset

**Site administration > Appearance > Kenda presets**

- **Use on this site** changes the look of the whole site at once, after a question. It needs `local/kenda:publish`.
- **Apply to category** gives a category its own preset. Kenda's own elements use its colours; buttons and links in the
  content keep the colours of the site.
- **Kids** switches on Simple view and drawings beside the next step. This counts for a preset of the whole site. In a category, a preset only
  changes the look, the words, the navigation and how courses start: choose the category under **Kenda Simple view** as well.
- Colours, corners and letters from the Studio win over the preset. They are settings of the theme.
- **Kenda look** in the menu of a category changes colours, corners, logo and the layout of courses for this category.
  People who manage only that category can use it, too. These changes show at once.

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
- Drag a link by its handle to move it, or press the handle and choose the place from a list. The arrows do the same in steps.
- A site can have up to 100 links.

## Giving Simple view to some people

**Site administration > Appearance > Kenda Simple view**

- **Categories** count for their courses and for the categories below them. The dashboard follows if all courses of a person are in
  these categories.
- **Cohorts** count on all pages.
- It is only for people who learn. Those who teach a course keep the full navigation there.
- To use it on the whole site, turn it on in the settings of the theme.

## The overviews

- They appear on the dashboard in the spaces for teaching and administration, if **Next step on the dashboard** is on in the theme.
- The Studio changes the cards and the numbers. These are the numbers without a choice:
- **People to check on** are people who were not in the course for ten days, or who did not hand in at least two assignments that were
  due in the last four weeks. Extensions, overrides and grades count. It is a hint to ask how somebody is, not a judgement, and it can
  be wrong, for example for work that was handed in on paper.
- **Where people stopped** lists steps that at least three people have not gone on to for a week. It needs completion tracking.
- With separate groups, people only see their own groups. If the site hides the last access, it stays hidden here.
- The numbers are kept for a while: work to grade for five minutes, or until you grade something, the state of courses for 30 minutes,
  and the status checks for ten.

## Preset files

Export a preset to get a complete example. Only `schema`, `shortname` and `name` are required:

```json
{
    "schema": 1,
    "shortname": "music",
    "name": "Music school",
    "terminology": {"courses": "My lessons", "teacher": "Music teacher"},
    "tokens": {"primary": "#9d174d", "accent": "#0284c7", "radius": 4}
}
```

Colours need six digits, and the radius is a number of pixels from 0 to 32. Settings that Kenda does not know are refused.
`"features": {"simpleview": true}` switches a feature of the theme on, and `false` switches it off. A complete file lists all names.
Files from earlier versions can have more words (`course`, `category`, `student`, `term`). They are accepted and left out, because
nothing showed them.

## Capabilities

| Capability | Allows to | Default roles |
| --- | --- | --- |
| `local/kenda:managepresets` | Use the Studio, save a draft and look at it; import and delete presets; choose the one of a category and change its look, at once | Manager |
| `local/kenda:managenavigation` | Add, change and delete links in the navigation; choose who gets Simple view | Manager |
| `local/kenda:publish` | Change the preset of the site, publish or discard the draft, and go back to a version | Manager |
| `local/kenda:viewtelemetry` | See how people are doing in a course on the overview for teaching | Manager, teacher, non-editing teacher |
| `local/kenda:managepins` | Pin pages and put off things in the inbox | Authenticated user |

## For developers

Plugins with other work that people grade can add it to **To grade**. Listen to the hook `local_kenda\hook\collect_grading` and add a
`local_kenda\local\grading_item` for each activity. The plugin has to check that the person may grade it, and to respect groups.

## Web services

| Function | Purpose |
| --- | --- |
| `local_kenda_apply_preset` | Uses a preset for a category or, with `local/kenda:publish`, for the site |
| `local_kenda_move_node` | Moves a link of the navigation |
| `local_kenda_toggle_pin` | Pins a page for the current person, or removes the pin |

## Privacy

The plugin stores the pages that a person pinned and the things in the inbox that they put off, with their titles. They are
exported and deleted with the data of the person. Versions of the configuration are stored with the person who saved them; they stay
without the name when a person is deleted. The browser remembers until its tab is closed whether only changed settings are shown.

The overviews store nothing about people. What they show is calculated from the data of Moodle and kept in the cache for a short time.

## Limitations

- **To grade** knows assignments and quizzes. Other activities appear if their plugin adds them.
- Marker allocation in assignments is not considered: everybody who may grade an assignment sees all the work in it.
- For anonymous submissions and for teams, the grading page opens without choosing a person.
- The overview for teaching looks at ten running courses at most.

- There is one draft for the whole site. If two people change it at the same time, the second one is asked to look again.
- Choosing a preset on its page, and everything about links, categories and Simple view, changes the site without a draft.
- The list of changed settings compares values with the defaults that plugins declare. Some plugins declare none.

## Contributing and support

See [CONTRIBUTING.md](CONTRIBUTING.md) and [SUPPORT.md](SUPPORT.md). Report security problems as described in
[SECURITY.md](SECURITY.md).

## License

Copyright 2026 [Nexterday](https://github.com/Nexterday). GNU GPL v3 or later, see [LICENSE](LICENSE).
Use at your own risk.
