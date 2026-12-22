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

$string['applytocategory'] = 'Apply to category';
$string['builtin'] = 'Built-in';
$string['cachedef_presets'] = 'Kenda presets and where they are used';
$string['category'] = 'Category';
$string['categorypresets'] = 'Categories with their own look';
$string['categorypresets_desc'] = 'A category uses its own preset for all courses in it, including those in subcategories. Everything else uses the preset of the site.';
$string['choosecategory'] = 'Choose a category';
$string['cornerspixels'] = 'Corners: {$a} pixels';
$string['deletepreset'] = 'Delete';
$string['deletepresetconfirm'] = 'This deletes the preset for good. Export it first if you may need it again.';
$string['deletepresetname'] = 'Delete {$a}';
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
$string['eventpresetassigned'] = 'Kenda preset applied';
$string['eventpresetdeleted'] = 'Kenda preset deleted';
$string['eventpresetimported'] = 'Kenda preset imported';
$string['eventpresetunassigned'] = 'Kenda preset removed from a category';
$string['exportpreset'] = 'Export';
$string['exportpresetname'] = 'Export {$a}';
$string['importfile'] = 'Preset file';
$string['importpreset'] = 'Import a preset';
$string['importpreset_desc'] = 'Choose a file that was exported from Kenda. Importing a preset does not apply it.';
$string['importreplace'] = 'Replace a preset with the same short name';
$string['inuse'] = 'Used on this site';
$string['kenda:managenavigation'] = 'Change the Kenda navigation of the site';
$string['kenda:managepins'] = 'Pin pages and snooze inbox items';
$string['kenda:managepresets'] = 'Choose Kenda presets for the site or a category';
$string['kenda:publish'] = 'Publish and roll back the Kenda configuration';
$string['kenda:viewtelemetry'] = 'See who needs help or grading in a course';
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
$string['useonsite'] = 'Use on this site';
$string['usepreset'] = 'Use {$a} on this site';
