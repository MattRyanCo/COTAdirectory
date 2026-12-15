# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [4.4.0] - 2026-12-15
#### Added
- Upcoming Anniversaries: enter any starting date, past or future, to see the week beginning on that date if it is a Sunday, or on the following Sunday if not. The page still opens on the next upcoming Sunday, and "Reset to upcoming week" returns to it.

#### Changed
- Upcoming Anniversaries lists are sorted by date, and the week label includes the year.

## [4.3.2] - 2026-12-14
#### Fixed
- Issue with latest deployment workflow. 

## [4.3.1] - 2026-12-14
#### Added
- New deployment workflow to auto deploy to SiteGround. 

#### Removed
- Extraneous style.css file in root. 

## [4.3.0] - 2026-12-14
#### Added
- Activity log: one line in `downloads/activity-log.csv` for each change to the database (add, modify or delete of a family, member or vestry entry; CSV imports; database resets), with the date and time, action, target, name affected, signed-in user and IP address. The file is created when the first change is logged. Times are US Eastern; set `ACTIVITY_LOG_TIMEZONE` in `.env` to change this.
- Utilities > Activity Log: view the log (newest first, with a filter box), download it as a CSV file, or delete it (type DELETE to confirm). A deleted log is replaced by a new one whose first entry records who deleted it.
- Staff and leadership changes are not logged yet: their update pages are still placeholders and don't change the database. Removing a vestry member is not logged because the vestry form has no remove option.

## [4.2.0] - 2026-11-05
**Breaking change:** the CSV file layout used by Export CSV Directory, Export Sample CSV and Import CSV Data has changed. Import still reads files in the old layout.

#### Changed
- Export CSV Directory now builds its columns from the database, so every family and member field is included, and new fields are picked up automatically. Member columns use the database names with the member number appended (`first_name1`, `last_name1`, `cell_phone1`, `email1`, `birthday1`, `baptism1`, `anniversary1`, `first_name2`, ...). Families are sorted by name, members are in the order they were entered, and the file can be imported again without losing anything.
- The marriage anniversary is exported and imported per member (`anniversaryN`) instead of one family-wide `annday` column.
- Export Sample CSV is generated from the database in the same layout.
- Import CSV Data reads the new layout and the old one (`fname1`, `lname1`, `bday1`, `bap1`, `cell1`, `email1`, `annday`). Columns are matched by name, every numbered member is read (blank slots are skipped), dates in mm/dd/yyyy keep their year, unreadable dates are left blank, and each family is saved together with its members.
- Import CSV Data reports how many families and members were added and which CSV lines were skipped, and makes an automatic database backup first.
- Generated PDF and RTF booklets are now downloaded through the app (`app-includes/download.php`), which requires sign-in, instead of directly from the `downloads` folder.

#### Fixed
- Reset Database no longer ends with a fatal "Table 'members' already exists" error.
- Export CSV Directory no longer leaves out marriage anniversaries or misaligns columns when a value contains a comma.
- RTF for External Use now replaces the `[staff]`, `[vestry]` and `[leadership]` intro placeholders with the current lists, as the PDF does. Intro page titles are centered and bold, and intro text uses a fixed-width font so the lists line up.
- RTF text is escaped for RTF instead of HTML, so "&" and apostrophes no longer appear as `&amp;` or `&#039;`, and accented characters print correctly.
- An empty Staff, Vestry or Leadership list no longer shows the "Directory Database is Empty" notice while generating the PDF or RTF.

#### Security
- New nginx rules file `deploy/nginx/cotadirectory-security.conf` blocks web access (403) to `backups/`, `downloads/`, `vendor/`, `deploy/`, hidden files and folders (including `.env` and `.git`; `.well-known` stays open for certificate renewal), and `.log`, `.sql`, `.csv`, `.md`, `.yml`, `.xml`, `.lock`, `.conf` and `composer.json` files. It must be included once in the live server's nginx site configuration (instructions in the file).
- `.htaccess` has the same rules for Apache (e.g. local Laragon development).
- Import no longer saves uploaded CSV files (which contain members' personal details) in `app-includes/uploads/`; it reads PHP's temporary upload file directly.
- The deploy workflow now copies hidden files too, deletes the unpacked release folder from the website, and removes `phpinfo.php`.

#### Removed
- `phpinfo.php`, which showed the server's full PHP configuration to anyone.

## [4.1.22] - 2026-11-05
#### Fixed
- Add Family now saves the Address 2 field.
- Edit Family now saves Marriage Anniversary changes for existing members, and new members added during an edit can be given an anniversary date.
- Edit Family: members added with "Add Another Family Member" are now all saved (previously only one was saved and the rest were dropped).
- Corrected the "family added successfully" link and the "Edit this family again" button so they open the correct family.
- Edit Family and Delete Family no longer show PHP "Deprecated" warnings inside empty fields (e.g. Line 3 on families created with Add Family). Saving the Edit form could previously write that warning text into the database.
- Update Vestry no longer shows PHP "Deprecated" warnings inside empty Name, Class, Role or Area Liaison fields, which could previously be saved to the database.
- Edit Family fields now have length limits matching the database, and a database error during an edit shows a readable message and saves nothing (previously a too-long value, e.g. in Line 3, crashed the page).

#### Changed
- PHP errors and warnings are now shown on screen only in local (Windows) development. On the live server they are written to the server error log instead, so they can no longer appear inside form fields.

## [4.1.21] - 2026-11-05
#### Changed
- Updated the Upcoming Anniversaries look ahead period to reflect Sunday to Saturday, rather than Sunday to Sunday. 
Updated the upcoming anniversaries week label to use a friendly text date format such as "Sun Nov 8".

## [4.1.20] - 2026-10-09
#### Fixed
- Corrected the family listing display so the final address line remains visible when a family has fewer than three members.

## [4.1.19] - 2026-09-28
#### Fixed
- Correct issue with incorrect number of blank pages being generated.

#### Added
- Moved font changes to use class constants for ease of maintence.
- Added total number of pages for PDF as class constant. 
- Class constant for number of families per printed page. 

#### Changed
- Adjusted font sizes for portrait sized output in all cases.
- Reset pdf output to always use portrait. Allow 3rd party to handle booklet arrangement. 
- Changed footer to center rather than left/right.  
- Total number of pages in PDF maintained as document being built.
- Printing instructions clarified for using 3rd party 'booklet' mode. 

#### Removed
- Unused functions - dummy_up_pages, enough_room_for_family

## [4.1.18] - 2026-09-23
#### Fixed
- Corrected issue with new printing instructions that caused the download PDF button to not be displayed. 

## [4.1.17] - 2026-09-23
#### Added
- On-screen editing of the Vestry db: Update Vestry now shows every entry on a single screen, with each Name/Class/Role/Area Liaison field editable and new members addable inline.
- Name field on the Vestry edit form is validated against the primary member db (with autocomplete) so vestry entries always link to a real member.

#### Changed
- Reworked Vestry edit form layout into labeled, row-based entries with spacing between them for readability.

## [4.1.16] - 2026-09-17
#### Changed
- Moved Printing instructions to its own function. 

#### Added
- Added Print Options nav item to just print out the booklet instructions.  

## [4.1.15] - 2026-09-02
#### Removed
- Deleted additional directory check in dump function. 

#### Fixed
- Add include for bootstrap in database dump & details functions. Sets up DotENV. 

## [4.1.14] - 2026-09-02
#### Added
- Call dump before any db modification action.
- Add time to db dump file to handle multiple edits on single day.
- Include action type in db dump file name for identification. 

## [4.1.13] - 2026-09-02
#### Added
- Database dump function to app. 

## [4.1.12] - 2026-08-18
#### Changed
- Adjusted styling of upcoming-anniversary-dates on desktop.
- Rework output of single family display on mobile.  
- Adjust styling of form on PDF for Booklet Printing options. 

### Fixed
- Correct issue of repeated anniversary date on display. 

## [4.1.11] - 2026-07-21
### Fixed
- Adjusted display of all forms to correct mis-alignment on desktop introduced in v4.1.9.

## [4.1.10] - 2026-07-21
### Fixed
- Adjusted display of family record to correct mis-alignment on desktop.

## [4.1.9] - 2026-07-21
### Changed
- Added Bootstrap 5 responsive navigation with hamburger menu behavior for tablet and mobile views.
- Applied responsive layouts to family management forms, print pages, and directory listing displays.
- Improved spacing and readability for staff, leadership, vestry, and family listing screens.

## [4.1.8] - 2026-07-13
### Changed
- Adjusted margins for output of lower section of vestry display. More room for liaison.

## [4.1.7] - 2026-07-10
### Changed
- Adjusted font for intro files output
- Made margins smaller for intro informaiton display
- Realigned VESTRY placeholder output to better fit to fixed width page
- Broke intro3 into 2 files to give vestry its own page. 
- Changed print instructions to set scale to custom 125%

## [4.1.6] - 2026-06-17
### Changed
- Documentation cleanup

## [4.1.5] - 2026-06-17
### Removed
- Cloud Connect Navigation Tree. Commented out. 

## [4.1.4] - 2026-06-17
### Fixed
- Corrected issue causing deprecation notice in class-membership-directory-printer.php
### Added
- File header documentation for app-includes\print-booklet-rtf.php

## [4.1.3] - 2026-06-06
### Fixed
- Corrected issue with 'add family' display link. 

## [4.1.2] - 2026-06-05
### Changed
- Display last name of leadership & vestry members where they are the primary family member. 

## [4.1.1] - 2026-06-05
### Added
- Placeholders for new db update functionality. 

## [4.1.0] - 2026-06-03
### Added

- Added staff, vestry and leadership as separate tables 
- Staff members do not need to be directory members. 
- Leadership and vestry members pull info from member db. They must be directory members. 
- Added shortcode format [xxx] tempalte tags that can be replaced by respective db contents. Used for [staff], [leadership], [vestry] in intro3.txt file. 

### Changed
- Reworked handling of intro files to permit formatted output of staff, leadership and vestry pages.
- Changed intro files to use monospaced Courier font to permit formatted layouts. 
- Modified intro files for narrower margins to enable more content
- Changed print options to default to including files in output
- Removed intermediate file closing in new ancilary member listing functions


## [4.0.23] - 2026-06-03
### Added
- Added Ministry Maintenance navigation to provide ways to maintain the supporting roles for the parish. 
- Logic to display the staff, vestry, and leadership roles from the new Ministry Maintenance navigation item.  

## [4.0.22] - 2026-06-03
### Added
- New flag based logic to prevent/allow intro and summary pages in printed output. 

## [4.0.21] - 2026-06-03
### Fixed
- Removed deprecated function usage in RTF print script. Passing null to parameter #1 ($string) of type string in /var/www/cotadirectory/app-includes/class-membership-directory-printer.php on line 33

## [4.0.20] - 2026-06-03

### Changed
- Corrected issue with marriage anniversaries listing all family members
- Change marriage anniversary, birthday and baptism dates display to mm/dd. 
- Addjusteds the width of the anniversary display to allow 1 line per entry. 

## [4.0.19] - 2026-06-02

### Add
- Added logic to process booklet generation based on summary/info page flags.
- Initialized the new flags to false in class definition. 
- Styling for new form and UI. 

### Changed
- Modified skills file to replace capwebsolutions with mattryanco. 
- Removed '(blank)' identified on blank pages in output. 

## [4.0.18] - 2026-05-22

### Add
- Added flag to turn off/on display of directory summary page. 

## [4.0.17] - 2026-03-27

### Fixed

- Added ability to edit secondary address fields. 


## [4.0.16] - 2026-03-25

### Changed

- spacing on display of family lines to add white space.

## [4.0.15] - 2026-03-01

### Changed

- Centralized family search logic with fuzzy suggestions reused across edit, display, and delete flows.

## [4.0.14] - 2026-03-01

### Added

- Added framework to access email service via api.   

## [4.0.13] - 2026-03-01

### Added

- Added logo to app in upper left of each page.  

## [4.0.12] - 2026-03-01

### Changed

- Move header functions to own file for clarity.
- Update includes app wide.   

## [4.0.11] - 2026-02-21

### Added

- Google analytics called to begin recording.  

## [4.0.10] - 2026-02-21

### Added

- Google analytics added. 

## [4.0.9] - 2026-01-22

### Added

- Option to export CSV list of email addresses with names. 


## [4.0.8] - 2026-01-22

### Changed

- Fixed date comparison logic for anniversary display. 

## [4.0.7] - 2026-01-07

### Added

- Add logic to manage updating intro files. 

## [4.0.6] - 2026-01-02

### Changed

- Adjust font size for longer name, even if last name is the same as family name. 

## [4.0.5] - 2026-01-02

### Changed

- Modified db to handle 3 line address fields of longer length
- Display address on up to 4 separate lines

## [4.0.4] - 2025-12-03

### Changed

- Modified output of intro text files to display custom title. 
- Changed year on title page to be dynamic. 
- Adjusted width of family editing screen form. 
- Output all names as capitalized.
- Rework printed output to adjust font size on lines with long names. 

## [4.0.3] - 2025-12-02

### Changed

- Correct issues with Display Directory adding blank lines on secondary rows. 
- Lint some source.

### Fixed

- Reworked sample csv export to align with new table definitions.
- Adjusted array processing to start export field numbering at 1 to align with new layout.

## [4.0.2] - 2025-12-02

### Changed

- Adjusted styling of password setup form. 

## [4.0.1] - 2025-12-02

### Changed

- Adjusted styling of login form. 
- Move all inline styles to style.css file. 

## [4.0.0] - 2025-12-02

### Add

- Added authentication to app. Enables users to register with their email address (which must be present in the members table). Prevents unauthorized users from access.

## [3.1.10] - 2025-12-01

### Change

- Rework display of anniversary since data field moved to members table.
- Lint each file touched to align with WP coding standards. 
- Navigation heading from Google Cloud to Cloud Connect 

### Remove

- Google CSV output option

### Fix

- Correct issue with main output loops not processing last family. 

## [3.1.9] - 2025-11-25

### Fix

- Protect array display if element is blank. 
- Address form width styling issue on edit-family page. 

### Change

- Correct issues with php coding standards adherance in several files. 

## [3.1.8] - 2025-11-21

### Fix

- Revert to 1 line input format. 
- Expand first name field to 50 characters.

## [3.1.7] - 2025-09-18

### Fix

- Correct issues with page ordering for internal pages.
- Removed footer for intentially blank pages to eliminate confusion. 

## [3.1.5] - 2025-08-20

### Fix

- Add library vlucas/phpdotenv to handling .env files and load in bootstrap. 

## [3.1.4] - 2025-08-20

### Add

- Place php ini instructions to temporaily show all errors. 

## [3.1.3] - 2025-08-20

### Change

- Rework include and references to app_Settings. 

## [3.1.2] - 2025-08-19

### Change

- Rework the constants class and methods using bootstrap. 

## [3.1.0] - 2025-08-18

### Fix

- Correct issues with printing and pagination / page numbering. 

## [3.0.1] - 2025-08-09

### Added

- Link to GitHub wiki with project documentation. Link added to header under 'Source' link. 

## [3.0.0] - 2025-07-24

### Added

- Shell to permit uploading of informational documents used in front of printed directory. 

### Changed

- Complete refactoring of include processing of all files for more streamlined maintenance. 

## [2.0.7] - 2025-07-23

### Changed

- Layout of most forms
- Converted all date values from string to actual PHP dates. 
- Updated Sample CSV export to align with updated db structure
- Reorganized nav to better name actions
- Significant styling updates for buttons and forms
- Changed display for single family

### Added

- Ability to add new family member on edit of existing family. 
- Added cancel/reset buttons on edit forms
- Added input checking on date fields

## [2.0.6] - 2025-07-18

### Added

- Ability to display 1 family. New item under Main Menu
- Prepopulate search, display and delete message pages with form values submitted previously. 

## [2.0.5] - 2025-07-18

### Added

- Provide additional search fields on Search and Delete processes. Needed when multiple families with same last name.

## [2.0.4.1] - 2025-07-18

### Fixed

- Move display of header to outside of conditional on search page. 

## [2.0.4] - 2025-07-18

### Added

- Add framework to support custom choice on look forward timeframe for anniversaries 

### Changed

- Converted navigation to support click to open rather than hover
- Upcoming anniversaries now looks forward 7 days instead of 14
- Tweaked styling of Delete page. 

### Fixed

- Reworked display and styling of family not found error on search.
- Remove error notice for RTF
- Correct destination for HOOME nav link to site root. 

## [2.0.3] - 2025-07-17

### Added

- Add notice for empty database across all functions.
- Removed some commented out old code.
- Reactivated static page output. 

### Removed

- Temporary navigation items

## [2.0.2] - 2025-07-17

### Added

- Add pre-header showing current version and link to source repo
- Add app header logic to read version info for display

## [2.0.1] - 2025-07-14

#### NOTE: This release of the changelog generated in part by Github Copilot reviewing commit history. 

Prompt:
Provide a summary of commits on the repo @MattRyanCo/COTAdirectory and identify all the changes applied since 2025-05-30. Format the output in markdown separated into 'Changed', 'Added', 'Fixed' areas. 

### Changed
- Update favicon image ([commit](https://github.com/MattRyanCo/COTAdirectory/commit/ead92bec781182190dbd8570962d668b9ba7f19b))_
- Major tweaking of print to accommodate spacing ([commit](https://github.com/MattRyanCo/COTAdirectory/commit/373b39e5353e4e392c156afe959bd0353e9729a9))
- Remove unneeded class structure from print ([commit](https://github.com/MattRyanCo/COTAdirectory/commit/f28549fb352be11f15b1eba7833971f0794a6fe8))
- Change function naming ([commit](https://github.com/MattRyanCo/COTAdirectory/commit/4b9ae6e962775cf77b1dfe5cb61e1a4e7ab2bdc6))
- Rework reset db to relocate form and header output ([commit](https://github.com/MattRyanCo/COTAdirectory/commit/bb7215f3641d2be14bfc48e634516b3220572511))
- Nav refactoring complete ([commit](https://github.com/MattRyanCo/COTAdirectory/commit/65da595b9c89d5214a7dd44c4e389aaae2bb99c6))
- State as of 6.26.2025 am before refactor of nav ([commit](https://github.com/MattRyanCo/COTAdirectory/commit/a80a62a464ea6a13afcc4375e809a501c248feb4))
- Tweak db connect to use constants ([commit](https://github.com/MattRyanCo/COTAdirectory/commit/e89bf9243f2272c938cf1847b1a474f9f34cea4b))
- Streamline db connctions. Add db info query ([commit](https://github.com/MattRyanCo/COTAdirectory/commit/b44b0672b49405d469660fefb1cd4966abcd9f63))
- Check upcoming dates from next sunday only ([commit](https://github.com/MattRyanCo/COTAdirectory/commit/9f4541041ba94c77d51fb3da85604b3f8866c064))
- Beginning of logic to adjust db connection depending on environment ([commit](https://github.com/MattRyanCo/COTAdirectory/commit/770ec498f931e2ab2503084d7ab33f756a7a3276))
- Comment out debug code ([commit](https://github.com/MattRyanCo/COTAdirectory/commit/490f1f2610e2cd78a021d0ebb0207b9822ea8ecf))
- Remove duplicate file from root ([commit](https://github.com/MattRyanCo/COTAdirectory/commit/eaed19063072a52730eafcdc74fb1211d3ebd1a3))
- Updates to align navigation across pages ([commit](https://github.com/MattRyanCo/COTAdirectory/commit/144fc64d89db62dbc9f487768c85d597b166706e))
- Create the booklet format output ([commit](https://github.com/MattRyanCo/COTAdirectory/commit/15156663d61baf927239cce0f068526dfb5b485e))
- Refactoring to create global for db access and includes

### Added
- Add in helper function to delete logic ([commit](https://github.com/MattRyanCo/COTAdirectory/commit/c28448d88fafbf923fff8d5c8365eb7e3fd4043f))
- Inlcude helper functions to get date formatters ([commit](https://github.com/MattRyanCo/COTAdirectory/commit/b70096c1f964467fccf2fa8953e2b293db8f84aa))
- Add error message functions to helpers ([commit](https://github.com/MattRyanCo/COTAdirectory/commit/2c6fe0ad703ef254ce25e78c06a61b5d71452cf6))
- Add logic to set db parms based on environment ([commit](https://github.com/MattRyanCo/COTAdirectory/commit/9b63050543dacf17de4c862015637ab8e7c4441f))
- Add nav item to display some info about database ([commit](https://github.com/MattRyanCo/COTAdirectory/commit/8d50d78eb3c89a4580fb14736efcd0eeca07a89c))
- Add login to handle name deletes ([commit](https://github.com/MattRyanCo/COTAdirectory/commit/ef2e94a529a28f0150132cc5fa61f12d58cdaafa))

### Fixed
- Remove comment code ([commit](https://github.com/MattRyanCo/COTAdirectory/commit/c566bb477354666605160d169a370f86b38db6d3))
- Fix styling of container ([commit](https://github.com/MattRyanCo/COTAdirectory/commit/362050f399de02dad8998939f818f93307b94cf4))
- Ignore log files ([commit](https://github.com/MattRyanCo/COTAdirectory/commit/81efc55f77b81bc0e9791ad9ae7cdea7c510aa6f))
- Correct issues with footer printing incorrectly ([commit](https://github.com/MattRyanCo/COTAdirectory/commit/8158c849e79b6d78a2217ff5c35a2fad8db1636a))
- Remove commented out/unneeded code ([commit](https://github.com/MattRyanCo/COTAdirectory/commit/0cb38aa576c30588fc84fc51a6ce27581f74b482))
---



For more details, see the [full commit history](https://github.com/MattRyanCo/COTAdirectory/commits?since=2025-05-30).

### Changed

- Reworked include structure to remove redundancy
- Moved database handling to its own class
- modularized main page heading 

## [2.0.0] - 2025-05-30

### Changed

- Applied WP naming conventions to files, functions, css classes. 

## [1.1.1] - 2025-05-23

### Added

- Add Date of Baptism metadata for all members - DoBap
- Added encoding function to ensure special characters in phone numages and email address display correctly. 
- Added dynamic column heading for data export permitting up to specified number of family members. 
- Add maxFamilyMembers constant in class-COTA_Family_Directory_App.php to define max size of members db entry. 

### Changed

- Completed development of Display function with styling.
- Revise CSV export to one line per family

## [1.0.0] - 2025-0513

### Added

- Initial commit of system
- Import CSV Data
- Export Directory as CSV
- Display Formatted Directory
- Print Formatted Directory
- Search & Edit Family
- Add New Family
- Reset Database

### Changed
### Depricated
### Removed
### Fixed
### Security
