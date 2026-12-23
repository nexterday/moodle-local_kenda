<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Language strings of the Kenda engine.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['addnode'] = 'Add a link';
$string['applytocategory'] = 'Apply to category';
$string['builtin'] = 'Built-in';
$string['cachedef_navigation'] = 'Links that the site added to the Kenda navigation';
$string['cachedef_pins'] = 'Pinned pages';
$string['cachedef_presets'] = 'Kenda presets and where they are used';
$string['cachedef_userfacts'] = 'Roles and cohorts of a person';
$string['category'] = 'Category';
$string['categorypresets'] = 'Categories with their own look';
$string['categorypresets_desc'] = 'A category uses its own preset for all courses in it, including those in subcategories. Everything else uses the preset of the site.';
$string['choosecategory'] = 'Choose a category';
$string['cornerspixels'] = 'Corners: {$a} pixels';
$string['deletenode'] = 'Delete the link';
$string['deletenodeconfirm'] = 'This removes the link from the navigation for everybody.';
$string['deletepreset'] = 'Delete';
$string['deletepresetconfirm'] = 'This deletes the preset for good. Export it first if you may need it again.';
$string['deletepresetname'] = 'Delete {$a}';
$string['editnode'] = 'Change a link';
$string['editnodename'] = 'Change {$a}';
$string['errorinboxgone'] = 'This is not in your inbox any more.';
$string['errornodelimit'] = 'There can be up to {$a} links. Delete one first.';
$string['errorpinlimit'] = 'You can pin up to {$a} pages. Remove one first.';
$string['errorpresetbuiltin'] = 'Built-in presets cannot be deleted.';
$string['errorpresetchoice'] = '"{$a->path}" has a value that is not known: {$a->value}';
$string['errorpresetcolour'] = '"{$a->path}" must be a colour such as #2563eb.';
$string['errorpresetduplicate'] = '"{$a->path}" contains the same value twice.';
$string['errorpreseticon'] = '"{$a->path}" must be a Moodle icon such as i/course.';
$string['errorpresetinuse'] = 'This preset is still used. Choose another one there first.';
$string['errorpresetjson'] = 'This is not a preset file. It must contain valid JSON.';
$string['errorpresetkey'] = '"{$a->path}" is not a known setting.';
$string['errorpresetlong'] = '"{$a->path}" is too long.';
$string['errorpresetmissing'] = '"{$a->path}" is missing or empty.';
$string['errorpresetradius'] = '"{$a->path}" must be a whole number from 0 to {$a->value}.';
$string['errorpresetschema'] = 'This preset was made for another version of Kenda.';
$string['errorpresetshortname'] = '"{$a->path}" must start with a lower case letter and may only contain lower case letters, numbers and underscores.';
$string['errorpresettype'] = '"{$a->path}" has the wrong type.';
$string['errorpreseturl'] = '"{$a->path}" must be a page of this site such as /my/, or a web address that starts with http:// or https://.';
$string['errorsnoozelimit'] = 'You can put off up to {$a} things. Do one of them first.';
$string['eventnodecreated'] = 'Link added to the Kenda navigation';
$string['eventnodedeleted'] = 'Link removed from the Kenda navigation';
$string['eventnodeupdated'] = 'Link in the Kenda navigation changed';
$string['eventpresetassigned'] = 'Kenda preset applied';
$string['eventpresetdeleted'] = 'Kenda preset deleted';
$string['eventpresetimported'] = 'Kenda preset imported';
$string['eventpresetunassigned'] = 'Kenda preset removed from a category';
$string['everybody'] = 'Everybody';
$string['exportpreset'] = 'Export';
$string['exportpresetname'] = 'Export {$a}';
$string['icon_badge'] = 'Badge';
$string['icon_calendar'] = 'Calendar';
$string['icon_chart'] = 'Chart';
$string['icon_course'] = 'Course';
$string['icon_dashboard'] = 'Dashboard';
$string['icon_folder'] = 'Folder';
$string['icon_grades'] = 'Grades';
$string['icon_home'] = 'House';
$string['icon_info'] = 'Information';
$string['icon_people'] = 'People';
$string['icon_place'] = 'Place';
$string['icon_search'] = 'Magnifying glass';
$string['icon_settings'] = 'Settings';
$string['icon_star'] = 'Star';
$string['importfile'] = 'Preset file';
$string['importpreset'] = 'Import a preset';
$string['importpreset_desc'] = 'Choose a file that was exported from Kenda. Importing a preset does not apply it.';
$string['importreplace'] = 'Replace a preset with the same short name';
$string['inbox'] = 'Inbox';
$string['inbox_later'] = 'After that';
$string['inbox_news'] = 'News for you';
$string['inbox_overdue'] = 'Overdue';
$string['inbox_snoozed'] = 'Put off until later';
$string['inbox_soon'] = 'Next seven days';
$string['inboxback'] = 'Comes back: {$a}';
$string['inboxdone'] = 'Mark as read';
$string['inboxdonename'] = 'Mark as read: {$a}';
$string['inboxempty'] = 'All done!';
$string['inboxempty_desc'] = 'There is nothing you have to do right now.';
$string['inboxmarkedread'] = 'Marked as read.';
$string['inboxsnoozed'] = 'Comes back: {$a}';
$string['inboxwake'] = 'Bring back';
$string['inboxwakename'] = 'Bring back: {$a}';
$string['inboxwoken'] = 'It is back in your inbox.';
$string['inuse'] = 'Used on this site';
$string['kenda:managenavigation'] = 'Change the Kenda navigation of the site';
$string['kenda:managepins'] = 'Pin pages and snooze inbox items';
$string['kenda:managepresets'] = 'Choose Kenda presets for the site or a category';
$string['kenda:publish'] = 'Publish and roll back the Kenda configuration';
$string['kenda:viewtelemetry'] = 'See who needs help or grading in a course';
$string['movedownname'] = 'Move {$a} down';
$string['moveupname'] = 'Move {$a} up';
$string['navigation'] = 'Kenda navigation';
$string['navigation_intro'] = 'Add links to the navigation of Kenda. In a space, they appear after the entries of the preset. In the bar at the top, they appear after the custom menu of the site.';
$string['newtab'] = 'New tab';
$string['nodecohorts'] = 'Cohorts';
$string['nodedeleted'] = '{$a} was deleted.';
$string['nodefield'] = 'Profile field';
$string['nodeheader'] = 'Bar at the top';
$string['nodeicon'] = 'Icon';
$string['nodelabel'] = 'Text';
$string['nodenewtab'] = 'Open in a new tab';
$string['nodenoparent'] = 'None';
$string['nodeparent'] = 'In the list of';
$string['nodeparent_help'] = 'Puts the link into a list that opens below another link in the bar at the top. The link above the list then only opens the list, so give the list everything that people need. There is one level of lists: the links of a link that goes into a list move up.';
$string['noderoles'] = 'Roles';
$string['nodesaved'] = '{$a} was saved.';
$string['nodespace'] = 'Place';
$string['nodespace_help'] = 'Learning is for everybody. Teaching is offered to people who teach a course, and administration to people who can open the site administration. The bar at the top is on all pages but exams, after the custom menu of the site. On small screens, its links are behind the menu button.';
$string['nodeurl'] = 'Address';
$string['nodeurl_help'] = 'A page of this site from its root, such as /course/index.php, or a complete address that starts with https://.';
$string['nodevalue'] = 'Value of the field';
$string['nodevisibility'] = 'Who sees the link';
$string['nodevisibility_desc'] = 'Everything you fill in has to be true for a person. With several roles or cohorts, one of them is enough. The link is only hidden: the page itself decides who may open it.';
$string['nonodes'] = 'No links yet.';
$string['pinadded'] = 'The page is pinned.';
$string['pinpage'] = 'Pin this page';
$string['pinremoved'] = 'The pin is removed.';
$string['pluginname'] = 'Kenda engine';
$string['preset'] = 'Preset';
$string['preset_corporate'] = 'Company';
$string['preset_corporate_industry'] = 'Workplace learning and compliance';
$string['preset_corporate_nav_catalogue'] = 'Course catalogue';
$string['preset_corporate_nav_certificates'] = 'Certificates';
$string['preset_corporate_nav_courses'] = 'My learning';
$string['preset_corporate_nav_dashboard'] = 'My workspace';
$string['preset_corporate_term_category'] = 'Business unit';
$string['preset_corporate_term_course'] = 'Track';
$string['preset_corporate_term_courses'] = 'My learning';
$string['preset_corporate_term_student'] = 'Learner';
$string['preset_corporate_term_teacher'] = 'Facilitator';
$string['preset_corporate_term_term'] = 'Quarter';
$string['preset_k12_bootcamp'] = 'School and bootcamp';
$string['preset_k12_bootcamp_industry'] = 'Schools and coding bootcamps';
$string['preset_k12_bootcamp_nav_badges'] = 'Badges';
$string['preset_k12_bootcamp_nav_courses'] = 'My quests';
$string['preset_k12_bootcamp_nav_dashboard'] = 'Home base';
$string['preset_k12_bootcamp_nav_deadlines'] = 'What is due';
$string['preset_k12_bootcamp_term_category'] = 'Class';
$string['preset_k12_bootcamp_term_course'] = 'Quest';
$string['preset_k12_bootcamp_term_courses'] = 'My quests';
$string['preset_k12_bootcamp_term_student'] = 'Learner';
$string['preset_k12_bootcamp_term_teacher'] = 'Mentor';
$string['preset_k12_bootcamp_term_term'] = 'Sprint';
$string['preset_medical'] = 'Medicine and labs';
$string['preset_medical_industry'] = 'Medical and clinical education';
$string['preset_medical_nav_competencies'] = 'Competencies';
$string['preset_medical_nav_courses'] = 'Rotations';
$string['preset_medical_nav_dashboard'] = 'Dashboard';
$string['preset_medical_nav_deadlines'] = 'Schedule';
$string['preset_medical_term_category'] = 'Department';
$string['preset_medical_term_course'] = 'Rotation';
$string['preset_medical_term_courses'] = 'Rotations and labs';
$string['preset_medical_term_student'] = 'Trainee';
$string['preset_medical_term_teacher'] = 'Preceptor';
$string['preset_medical_term_term'] = 'Clinical block';
$string['preset_university'] = 'University';
$string['preset_university_industry'] = 'Higher education';
$string['preset_university_nav_courses'] = 'My courses';
$string['preset_university_nav_dashboard'] = 'Dashboard';
$string['preset_university_nav_deadlines'] = 'Deadlines';
$string['preset_university_nav_grades'] = 'Grades';
$string['preset_university_term_category'] = 'Faculty';
$string['preset_university_term_course'] = 'Course';
$string['preset_university_term_courses'] = 'My courses';
$string['preset_university_term_student'] = 'Student';
$string['preset_university_term_teacher'] = 'Instructor';
$string['preset_university_term_term'] = 'Semester';
$string['presetapplied'] = '{$a} is now used on this site.';
$string['presetappliedcategory'] = '{$a->preset} is now used in {$a->category}.';
$string['presetdeleted'] = '{$a} was deleted.';
$string['presetimported'] = '{$a} was imported.';
$string['presetremoved'] = '{$a} uses the preset of the site again.';
$string['presets'] = 'Kenda presets';
$string['presets_intro'] = 'A preset sets the colours, corners, words and navigation of Kenda for a kind of institution. Pick one, you can change it at any time.';
$string['presetsettingslink'] = 'Open the theme settings';
$string['presetsettingswin'] = 'The Kenda theme has its own colours or corners, and they win over the preset for the whole site.';
$string['privacy:metadata:local_kenda_drafts'] = 'Versions of the configuration, saved by administrators.';
$string['privacy:metadata:local_kenda_drafts:label'] = 'The name of the version.';
$string['privacy:metadata:local_kenda_drafts:status'] = 'Whether the version is a draft, published or archived.';
$string['privacy:metadata:local_kenda_drafts:timecreated'] = 'When the version was saved.';
$string['privacy:metadata:local_kenda_drafts:userid'] = 'The person who saved the version.';
$string['privacy:metadata:local_kenda_user_pins'] = 'Pages that a person pinned, and inbox items they snoozed.';
$string['privacy:metadata:local_kenda_user_pins:itemtype'] = 'Whether the item is pinned or snoozed.';
$string['privacy:metadata:local_kenda_user_pins:snoozeuntil'] = 'When a snoozed item comes back.';
$string['privacy:metadata:local_kenda_user_pins:title'] = 'The title of the page.';
$string['privacy:metadata:local_kenda_user_pins:url'] = 'The address of the page.';
$string['privacy:metadata:local_kenda_user_pins:userid'] = 'The person who pinned or snoozed the item.';
$string['privacy:path:drafts'] = 'Saved versions';
$string['privacy:path:pins'] = 'Pinned and snoozed';
$string['removecategory'] = 'Use the preset of the site';
$string['removecategoryname'] = 'Use the preset of the site for {$a}';
$string['removepinname'] = 'Remove the pin: {$a}';
$string['simplecategories'] = 'Categories';
$string['simplecategories_help'] = 'People who learn in a course of these categories get Simple view there. Categories below them count as well. The dashboard and other pages of the site follow if all of their courses are in these categories.';
$string['simplecohorts'] = 'Cohorts';
$string['simplecohorts_help'] = 'Members of these cohorts get Simple view on all pages, except in courses that they teach.';
$string['simpleview'] = 'Kenda Simple view';
$string['simpleview_desc'] = 'Simple view shows the next step and a few fixed places: home, text size and help. Choose who gets it. It is only for people who learn. Those who teach or manage keep the full navigation, and can open a preview under "More". To use it on the whole site, turn it on in the settings of the theme.';
$string['snooze'] = 'Later';
$string['snooze_hours'] = 'In three hours';
$string['snooze_tomorrow'] = 'Tomorrow morning';
$string['snooze_week'] = 'In a week';
$string['snoozename'] = 'Later: {$a}';
$string['somepeople'] = 'Some people';
$string['untitledpage'] = 'Page';
$string['useonsite'] = 'Use on this site';
$string['usepreset'] = 'Use {$a} on this site';
