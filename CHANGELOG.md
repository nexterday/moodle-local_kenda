# Changelog

## 0.14.3 (2027-01-01)

- **To grade** and the overview for teaching tell people who teach nowhere that they have no permission. They read "Nothing waits for
  a grade" before. Nothing of others was shown. People who teach and have no work waiting still read that sentence.

## 0.14.2

- The inbox shows notifications with an ampersand in the subject as they are, for example the one about a new sign-in on a site called
  "A & B". It showed "A &amp;amp; B".

## 0.14.1 (2026-12-25)

- In the list of work to grade, the time that something has waited stays on one line beside long names.

## 0.14.0

- The word of a preset for a teacher now shows: it marks what teachers write in a forum. With the preset **University**, the
  mark is now "Instructor" instead of "Teacher".
- Presets no longer have words for a course, a category, a student and a term, because nothing showed them. Files that have them can
  still be imported. The sample in the Studio shows the name for "My courses", as the site does.
- Needs `theme_kenda` 0.17.0.

## 0.13.0

- **Take the colour of the logo** waits until a new logo has loaded.
- Presets show their two colours as a strip, without a box around them.
- **Warnings beside choices**: what changes at once without a draft, that a hidden link is not locked, who sees the overview for teaching,
  and how many people get Simple view. Each says "Note", "Warning" or "Danger" in words.
- Publishing a draft, using a preset on the site and removing the look of a category ask first.
- A file that replaces a preset in use says where it is used, and needs a second tick.
- Security: names of imported presets and links of the navigation could contain a script that ran for others who manage the site. Update
  if people import presets, or if several people manage Kenda.
- Publishing asks to look again if somebody changed the draft in the meantime. A preset that a draft uses can only be replaced by
  people who may publish, and cannot be deleted.
- **People to check on** respects groups and permissions of single assignments, leaves out anonymous assignments and suspended accounts,
  and forgets names at once when somebody loses a group or a permission in the course.
- A logo can have up to 1 MB.
- **People to check on** says by which rules people are in the list, and that it can be wrong.

## 0.12.0

- Six presets: **Kids**, **School**, **University**, **Training**, **Enterprise** and **Medicine and labs**. **Kids** switches on Simple
  view and the pictures of the theme, and leaves out the goal for the week.
- **School and bootcamp** is now **School**, with plainer words and units instead of a board. **Company** is now **Enterprise**. Sites and
  categories that use them keep them under the new name.
- Its entry **Certificates** is now called **Badges**, because that is what the page shows.
- The page with the presets says which features a preset switches on or off.
- Presets no longer have `missionbrief`, which never had an effect. Files with it still load.
- The Studio showed the features of the preset of the site, not of the one in the draft, if the site uses an imported preset.

## 0.11.0

- Presets decide which features of the Kenda theme are on, with the section `features`. What the site decides itself counts more.
- The Studio has a switch for every feature, in the same groups as the theme. Features that are as in the preset follow it.

## 0.10.1

- Only people with `local/kenda:publish` can change the preset of the site on the page for presets or with the web service, and replace
  the preset that the site uses with a file. Until now, `local/kenda:managepresets` was enough for that.

## 0.10.0

- **Kenda Studio**: look, start pages and additions of Kenda in one place, with a draft, a preview on the whole site that only you see,
  and publishing.
- **Versions**: the last ten states of the whole configuration, to go back to.
- A logo for the site or for a category, letters, and a sample that shows the look while you choose it.
- Categories can change colours, corners, logo and the layout of courses, also by people who manage only that category.
- The cards of the dashboard, and the numbers behind **People to check on** and **Where people stopped**, can be chosen.
- The site administration starts with the places that people need most. **Only changed settings** hides all others on a page, and
  **Changed settings** under **Reports** lists them for the whole site.
- Links of the navigation can be dragged, also with the keyboard.
- The overview for administration shows the draft and the last version.

## 0.9.0

- The dashboard of people who teach starts with an overview: work to grade, people to check on, steps where people stopped, and how many
  were here in the last seven days.
- New page **To grade** with everything that waits for a grade in all courses, the oldest first. **Start grading** opens the grading page
  of Moodle at the person who has waited longest.
- The dashboard of administrators starts with the status checks of Moodle that need attention, and the additional plugins.
- The cards under `decks` in a preset count now. Files with the names of earlier versions still load.
- The hook `local_kenda\hook\collect_grading` lets plugins add work that waits for a grade.
- The capability `local/kenda:viewtelemetry` decides who sees how people are doing in a course.

## 0.8.0

- Links of the site can also go into the bar at the top, after the custom menu of Moodle. A link there can have a list with links of
  its own, and visitors see the ones without conditions.
- Links can open in a new tab. They have a hint that says so.
- Presets no longer open activities in the focus view by themselves, and no longer have larger work areas in exams. Preset files with
  `stage` or `expandcanvas` still load; these two settings are left out.

## 0.7.0

- The course defaults of a preset count now: `layout` is how courses start, and `minimap`, `nextdock` and `slashinserter` are the line
  with the units, the next step in it, and the window for adding something. `missionbrief` has no effect yet.

## 0.6.0

- Page to give Simple view of the theme to the courses of some categories or to the members of some cohorts. Changes are in the log
  of the configuration.

## 0.5.0

- **Inbox** in the navigation: dates that are overdue or come up in the next 30 days, and notifications that were not read yet.
  It has the dates of all activities that use the calendar of Moodle.
- Things can be put off for three hours, until tomorrow or for a week. They come back a day before they are due at the latest.
- Pinned pages can be sorted and removed on the page of the inbox, also when the page behind a pin is gone.
- The options `inbox` and `commandpalette` under `navigation` in a preset count now.

## 0.4.0

- The options under `exam` in a preset count on the exam page of the theme: `calmtimer` for the quiet remaining time and
  `expandcanvas` for larger work areas.

## 0.3.0

- The activities under `stage` in a preset open in the focus view of the theme by themselves.

## 0.2.0

- The theme shows the navigation of the preset, with a rail at the side or a bar at the top.
- Page to add links to the navigation, for everybody or for some roles, cohorts or values of a profile field.
- Pinned pages, with the web service `local_kenda_toggle_pin`.
- Events when links are added, changed or deleted.

## 0.1.0

- Presets for universities, medicine and labs, companies, and schools and bootcamps, with colours, corners, words, navigation
  and defaults for courses. University is used until you choose another one.
- Page to choose a preset for the site or for a course category, and to import, export and delete presets.
- Web service `local_kenda_apply_preset`.
