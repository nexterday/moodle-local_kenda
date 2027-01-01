# Test plan

Tester: ______  Date: ______  Version: ______  Moodle: ______  Browser: ______

## Setup

Moodle 5.0 to 5.3 with `theme_kenda` as the theme, this plugin, and cron.

| Test data | |
| --- | --- |
| Categories | "Medicine" with the subcategory "Nursing", "Law" |
| Course "Anatomy & Physiology" | in "Nursing", with an assignment and a quiz with an essay question |
| Students | 12, of whom two have not been in the course for two weeks |
| Teacher, second teacher | the second one is in a separate group |
| Manager of the category "Medicine" | no rights for the site |
| Work | 6 submissions without a grade, 3 finished attempts to grade |

## Automatic tests

| What | Command from the Moodle root |
| --- | --- |
| Unit tests | `vendor/bin/phpunit --testsuite local_kenda_testsuite` |
| One class | `vendor/bin/phpunit --filter inbox_test` |
| Browser tests | `php admin/tool/behat/cli/run.php --tags=@local_kenda` |

## Short round

- [ ] TP-01 **Kenda presets**: use "University" on the site. Colours and navigation change at once.
- [ ] TP-02 **Kenda Studio**: change the first colour and save. Another person still sees the old one.
- [ ] TP-03 **Look at the site with the draft**, then **End the preview**.
- [ ] TP-04 **Publish**. After a minute everybody has the new colour.
- [ ] TP-05 **Go back to this version** with the version before.
- [ ] TP-06 The dashboard of the teacher starts with 9 pieces of work to grade.
- [ ] TP-07 **To grade**: the oldest work is first, its button opens the right person in the grading page.
- [ ] TP-08 The inbox of a student: the assignment is under "Next seven days". Its name shows "&" correctly.
- [ ] TP-09 Put it off. It moves to "Put off until later", and **Bring back** works.
- [ ] TP-10 Pin the page, find it in the navigation, remove the pin.

## Presets and categories

- [ ] TP-20 Give "Medicine" a preset of its own. "Nursing" and its course follow, "Law" does not.
- [ ] TP-21 The manager of the category changes its look and cannot open the Studio.
- [ ] TP-22 Export a preset, import it on a second site. It is in the list and not applied.
- [ ] TP-23 Import a file with an unknown setting, a colour of three digits and a radius of 99. It is refused, and nothing is saved.
- [ ] TP-24 Simple view for one cohort: its members have it on all pages, a member who teaches keeps the full navigation in the own
  course.

## Navigation

- [ ] TP-30 A link for one role and one cohort: only people with both see it.
- [ ] TP-31 A link into the list of another one in the bar at the top, on a computer and on a phone.
- [ ] TP-32 Move a link with the handle, with the list of places and with the arrows.
- [ ] TP-33 The address `javascript:alert(1)` is refused.

## Overviews and inbox

- [ ] TP-40 The second teacher sees work of the own group only, in the list and in the number.
- [ ] TP-46 Open `/local/kenda/grading.php` by its address as a student, as a guest and as somebody without a course: no permission. A
  teacher with nothing to grade reads "Nothing waits for a grade", and so does a manager without a course. Automatic:
  `overview_test`, `overview.feature`.
- [ ] TP-41 The two missing students are under "People to check on". One with an extension is not listed because of the assignment.
- [ ] TP-42 Grade one submission. The number falls by one at once.
- [ ] TP-43 Hide the course. Its entries disappear from the inbox of the students.
- [ ] TP-44 A submission date is put off by the teacher. The inbox shows the new date.
- [ ] TP-45 Something put off comes back a day before it is due.

## Real test

1. A copy of a site with 500 courses or more.
2. Measure the dashboard of a teacher with 20 courses and of an administrator, first with empty caches, then again.
3. Compare the number of pieces to grade with the grading pages of five courses.
4. Change the preset at a busy time of a test day, and watch how long pages have the old colours.
5. Pass: all numbers agree, the second visit takes less than a second, nobody sees work of a foreign group.

## Tracing a problem

- A number is old: the lists are kept for some minutes, see "The overviews" in the [reference](reference.md#the-overviews). Purge the caches to exclude it.
- A colour does not change: a value in the Studio wins over the preset, and the preset of a category over that of the site.
- An entry is missing in the inbox: does the calendar of Moodle have it? If not, the activity has no date for this person.
- For a report: which page, which role, the preset, and whether a draft or a preview was open.
