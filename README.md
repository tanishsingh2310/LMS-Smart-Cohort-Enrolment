# Smart Cohort Enrolment

Smart Cohort Enrolment is a lightweight LMS enrolment plugin designed to simplify selective user enrolment through cohorts. It provides a streamlined interface for selecting cohort members and automatically assigning their existing system roles at course level.

## Features

- Direct access from the course Participants page.
- Searchable cohort selection.
- Automatic loading of cohort members.
- Individual and bulk user selection.
- Search by full name and enrollment number.
- Ascending and descending column sorting.
- Automatic system role retrieval and assignment.
- Conditional Enrollment No. column for student cohorts.
- Duplicate enrolment prevention.
- Colour-coded enrolment statuses.
- Automatic modal closure after successful enrolment.
- Automatic Participants page refresh.
- Responsive and user-friendly interface.
- No additional role configuration required.
- No core file modifications.

## Installation

1. Download the latest release ZIP package.
2. Log in to the LMS as an administrator.
3. Navigate to Site administration → Plugins → Install plugins.
4. Upload the plugin ZIP package.
5. Complete the installation or upgrade.
6. Enable Smart Cohort Enrolment globally.
7. Purge all caches.

## Usage

1. Open the desired course.
2. Navigate to the Participants page.
3. Click Enrol from cohort.
4. Select a cohort.
5. Select the required users using the checkboxes.
6. Click Enrol users.

The plugin automatically retrieves existing system roles and enrols the selected users. After successful enrolment, the modal closes and the Participants page refreshes.

## Automatic Role Assignment

The plugin retrieves existing system-level roles directly from the LMS. No manual role assignment or role mapping configuration is required.

The Enrollment No. column is displayed only for cohorts containing users with the system role shortname `students`.

## Technical Details

| Property | Value |
|---|---|
| Plugin name | Smart Cohort Enrolment |
| Component | enrol_smartcohort |
| Current version | 1.1.3 |
| Plugin type | Enrolment |
| Backend | PHP |
| Frontend | JavaScript, CSS |
| Custom database tables | None |

## Security

The plugin uses native enrolment APIs, capability validation, cohort membership verification and duplicate enrolment prevention.

## Compatibility

Target LMS version: 4.1 and above. Compatibility should be verified against the specific deployment environment.

## License

GNU General Public License v3.0, subject to the applicable source code licensing requirements.
