# Kenda engine

Adapts the [Kenda theme](https://github.com/nexterday/moodle-theme_kenda) for Moodle to your institution, and brings scattered work together in one list.

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/overview-dark.svg"><img src="docs/images/overview-light.svg" width="100%" alt="The faculties Medicine, Law and Arts. With the theme alone, all three have the same look. With the engine, Medicine has a look of its own, and the site gets three new pages: Studio, To grade and Inbox."></picture>

Administrators choose the look and try it as a draft first. A faculty can have a look of its own. Teachers get one list of all work to grade,
and everybody gets an inbox with dates and news. The new pages are in the navigation of the theme.

Kenda is a hobby project, inspired by watching a little kid navigate a Moodle LMS. Version 0.14.3 is a development version and
**not ready for production**.

> [!IMPORTANT]
> **Which plugins are needed.** This plugin needs the [Kenda theme](https://github.com/nexterday/moodle-theme_kenda)
> (`theme_kenda`), which makes the pages and the navigation. Three blocks are optional: see [the parts of Kenda](#the-parts-of-kenda).

## What happens when ...

Five cases. Names, dates and numbers are examples.

### ... a new look is not ready yet?

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/scene-1-dark.svg"><img src="docs/images/scene-1-light.svg" width="100%" alt="Three steps. You save new colours as a draft, and only the Studio shows them. You look at the whole site with the draft, while all others see the old site. You publish, and everybody gets the new look."></picture>

**Manager:** works in the **Kenda Studio** and publishes when it is right. There is one draft for the whole site.

### ... the published look was a mistake?

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/scene-2-dark.svg"><img src="docs/images/scene-2-light.svg" width="100%" alt="Three steps. The published version New colours is in use and hard to read. You choose the version before it, New links, and go back. The site is back, and the version New colours stays in the list."></picture>

**Manager:** goes back in the Studio, under **Versions**. This takes back the whole configuration of Kenda, not only the
colours: also links, faculties and Simple view. [What a version contains](docs/reference.md#the-studio)

### ... one faculty wants its own look?

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/scene-3-dark.svg"><img src="docs/images/scene-3-light.svg" width="100%" alt="Three steps with a tree of categories: the site, Medicine with Nursing below it, and Law. At first all have the same look. The manager of Medicine picks colours and a logo. Nursing below it follows, and Law stays as it was."></picture>

**Manager of the category:** opens **Kenda look** in its menu. The change shows at once, without a draft. Buttons and links in the content keep
the colours of the site.

### ... work to grade waits in several courses?

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/scene-4-dark.svg"><img src="docs/images/scene-4-light.svg" width="100%" alt="Three steps. Work to grade waits in three courses: 1 in Writing, 4 in Biology, 2 in History. One list has all 7 pieces, and what has waited longest comes first. When the four from Biology are graded, 3 are left and the letter from History is next."></picture>

**Teacher:** opens **To grade** and presses one button. With separate groups, teachers see only work of their own groups. The list knows
assignments and quizzes; other plugins can add theirs.

### ... a student puts off a task?

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/scene-5-dark.svg"><img src="docs/images/scene-5-light.svg" width="100%" alt="Three steps on a line from Monday to Friday. On Monday, a task that is due on Friday is in the inbox. Lena puts it off for a week, which is after the due date. It comes back on Thursday, a day before it is due."></picture>

**Student:** chooses **Later** in the inbox. The date in the course does not change, and teachers do not see the choice.

## The parts of Kenda

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/figure-1-dark.svg"><img src="docs/images/figure-1-light.svg" width="100%" alt="The parts of Kenda as a stack, installed from the bottom upwards. Moodle is at the bottom, then the theme, which all other parts need, then the engine, then three optional blocks: Next step, Your teachers and Quick links."></picture>

[Next step](https://github.com/nexterday/moodle-block_kenda_nextup) shows a student what to do next in a course.
[Your teachers](https://github.com/nexterday/moodle-block_kenda_instructor) shows whom to ask and when.
[Quick links](https://github.com/nexterday/moodle-block_kenda_vault) leads to places outside of Moodle. The engine works without them; they need it.

## What it cannot do

- **People to check on** is a hint to ask how somebody is, not a judgement. It can be wrong, for example for work handed in on paper.
- **A hidden link is not a locked door.** The page behind it decides who may open it.
- **Not everything has a draft.** Presets chosen on their own page, categories, links and Simple view change the site at once.

All others are under [limitations](docs/reference.md#limitations).

## Evidence

Version 0.14.3 passes 204 unit tests on PostgreSQL and MariaDB and 30 browser scenarios in Chrome, all on Moodle 5.3. The version
before it passed on Moodle 5.0 too.

Not tested: real phones, MySQL, and sites with thousands of courses. Try it on a copy of your site first. The
[test plan](docs/TEST_PLAN.md) says how to repeat the tests.

## Set it up

The engine needs Moodle 5.0 to 5.3, PHP 8.2 or later and the Kenda theme.

1. Install the Kenda theme.
2. Copy this plugin to `local/kenda` (`public/local/kenda` from Moodle 5.1).
3. Open **Site administration > Notifications** and follow the steps.
4. Choose a preset under **Site administration > Appearance > Kenda presets**. There is one each for kids, school, university, training,
   enterprise and medicine.

The plugin stores pinned pages, postponed inbox entries and who saved a version. It contacts no external service.

## Read more

| You want to | Page |
|:--|:--|
| See all parts, with pictures | [Reference](docs/reference.md#what-it-does) |
| Choose or exchange a preset | [Presets](docs/reference.md#choosing-a-preset), [preset files](docs/reference.md#preset-files) |
| Add own links to the navigation | [Navigation](docs/reference.md#changing-the-navigation) |
| Give Simple view to some people | [Simple view](docs/reference.md#giving-simple-view-to-some-people) |
| Understand the overview for teachers | [The overviews](docs/reference.md#the-overviews) |
| Decide who may do what | [Capabilities](docs/reference.md#capabilities) |
| Know why it is built like this | [Design decisions](docs/reference.md#design-decisions) |

See also [upgrading](UPGRADING.md), [changes](CHANGELOG.md), [support](SUPPORT.md), [contributing](CONTRIBUTING.md) and the
[security policy](SECURITY.md).

## Colophon

| Checks on `main` | Current release | Moodle | Licence |
|:--|:--|:--|:--|
| [![Result of the latest checks](https://img.shields.io/github/actions/workflow/status/nexterday/moodle-local_kenda/ci.yml?branch=main&style=flat-square&label=&color=57534c)](https://github.com/nexterday/moodle-local_kenda/actions/workflows/ci.yml) | [![Latest release](https://img.shields.io/github/v/release/nexterday/moodle-local_kenda?include_prereleases&style=flat-square&label=&color=57534c)](https://github.com/nexterday/moodle-local_kenda/releases) | 5.0 to 5.3 | [GNU GPL v3 or later](LICENSE) |

Copyright 2026 [Nexterday](https://github.com/nexterday). Use at your own risk.
