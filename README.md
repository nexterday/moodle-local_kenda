# Kenda engine

The companion plugin of the [Kenda theme](https://github.com/nexterday/moodle-theme_kenda) for Moodle.

The Kenda theme decides how Moodle looks. This plugin lets an institution adapt that look, for the whole site or for one faculty.
It also gives teachers one list of all work to grade, and everybody an inbox with their dates.

Kenda is a hobby project, inspired by watching a little kid navigate a Moodle LMS. Version 0.14.2 is a development version and
**not ready for production**.

![Figure 1. The parts of Kenda stacked in order: Moodle at the bottom, then the theme, the engine and three blocks.](docs/images/figure-1.svg)

*Figure 1. The parts are installed from the bottom up. Each one needs those below it.*

> [!IMPORTANT]
> **Which plugins are needed.** This plugin needs the [Kenda theme](https://github.com/nexterday/moodle-theme_kenda)
> (`theme_kenda`). Three blocks are optional: [Next step](https://github.com/nexterday/moodle-block_kenda_nextup),
> [Your teachers](https://github.com/nexterday/moodle-block_kenda_instructor) and
> [Quick links](https://github.com/nexterday/moodle-block_kenda_vault).

## What it adds

| Part | Purpose |
|:--|:--|
| Presets | A starting point for kids, school, university, training, enterprise or medicine |
| Faculty look | Own colours, logo and course layout for a category |
| Studio | Try a new look as a draft, then publish it |
| Navigation | Own links, for everybody or for some roles and cohorts |
| To grade | Assignments and quizzes of all courses, oldest first |
| Overviews | People to check on, for teachers; status checks, for administrators |
| Inbox | Overdue work, the next 30 days and new notifications |

## Design

| Decision | Reason | Cost |
|:--|:--|:--|
| Changes in the Studio start as a draft | Nobody sees unfinished work | One draft for the whole site |
| Keep the last ten versions | A mistake can be undone | Older versions are not kept |
| Calculate the overviews, never store them | No new records about people | Numbers can be some minutes old |

## Scope

**People to check on** is a hint to ask how somebody is, not a judgement. It can be wrong, for example for work handed in on
paper. **To grade** knows assignments and quizzes; other plugins can add their own work.

A hidden link is not a locked door: the page behind it decides who may open it. Some pages change the site at once, without a
draft. The [reference](docs/reference.md) shows pictures and explains each part, all rights and all limits.

## Evidence

Version 0.14.2 passes 196 unit tests and 27 browser scenarios on Moodle 5.0 and 5.3, with PostgreSQL and Chrome.

Not tested: real phones, MySQL, and sites with thousands of courses. Try it on a copy of your site first. The
[test plan](docs/TEST_PLAN.md) says how to repeat the tests.

## Operation

The engine needs Moodle 5.0 to 5.3, PHP 8.2 or later and the Kenda theme.

1. Install the Kenda theme.
2. Copy this plugin to `local/kenda` (`public/local/kenda` from Moodle 5.1).
3. Open **Site administration > Notifications** and follow the steps.
4. Choose a preset under **Site administration > Appearance > Kenda presets**.

The plugin stores pinned pages, postponed inbox entries and who saved a version. It contacts no external service.

Further reading: [upgrading](UPGRADING.md), [changes](CHANGELOG.md), [support](SUPPORT.md), [contributing](CONTRIBUTING.md).
Please report security problems as described in the [security policy](SECURITY.md).

## Colophon

| Checks on `main` | Current release | Moodle | Licence |
|:--|:--|:--|:--|
| [![Result of the latest checks](https://img.shields.io/github/actions/workflow/status/nexterday/moodle-local_kenda/ci.yml?branch=main&style=flat-square&label=&color=57534c)](https://github.com/nexterday/moodle-local_kenda/actions/workflows/ci.yml) | [![Latest release](https://img.shields.io/github/v/release/nexterday/moodle-local_kenda?include_prereleases&style=flat-square&label=&color=57534c)](https://github.com/nexterday/moodle-local_kenda/releases) | 5.0 to 5.3 | [GNU GPL v3 or later](LICENSE) |

Copyright 2026 [Nexterday](https://github.com/nexterday). Use at your own risk.
