# CEDMS – implementation update

This is an update to the supplied `CEDMS` Core PHP/MySQLi project. Existing modules and existing attendance records are retained; attendance screens and attendance processing have been retired.

## 1. Install / update

1. Make a backup of the existing `department_management` database and the existing `CEDMS` folder.
2. Replace the existing project folder with this updated `CEDMS` folder (or merge the files, preserving local configuration changes).
3. Check `config/db.php` and set the MySQL host, username and password for your machine.
4. Open phpMyAdmin, select the `department_management` database and import **`database_update.sql` once**. It adds the new LMS and placement tables/columns and keeps existing student, faculty, subject, timetable, placement and attendance records. Do not run the migration repeatedly; it includes one-time ALTER statements.
5. Install the XLSX dependency from the project directory:

   ```bash
   composer install
   ```

   This installs PhpSpreadsheet from `composer.json`. The placement export endpoint deliberately emits a genuine `.xlsx` workbook and reports a dependency error if PhpSpreadsheet is not installed; it does not rename CSV files.
6. Ensure PHP has `mysqli`, `fileinfo` and file uploads enabled. Give the web server write permission to `econtent/uploads`, `econtent/submissions` and `uploads/placements`.
7. Open `http://localhost/CEDMS/auth/login.php`.

## 2. Main new routes

- Faculty E-Content: `econtent/index.php`
- Admin faculty-subject allocation: `econtent/assign.php`
- Faculty resource management: `econtent/manage.php`
- Student dashboard: `auth/student_portal.php`
- Student My Learning: `auth/my_learning.php`
- Student subject/unit page: `auth/learning_subject.php`
- Student assignment submission: `auth/submit_assignment.php`
- Student timetable/profile/submissions/applications: `auth/my_timetable.php`, `auth/my_profile.php`, `auth/my_submissions.php`, `auth/my_applications.php`
- Admin / authorized faculty placement drives: `placements/drives.php`
- Placement permission assignment: `placements/permissions.php`
- Placement application report export: `placements/export.php`

## 3. Faculty and student workflow

1. Admin allocates a subject, semester and division to a faculty member from E-Content → Assign Subjects to Faculty.
2. Faculty signs in using their faculty code or university email, opens E-Content, selects an assigned class and uploads materials.
3. Only Published resources in the student's semester and division are shown to that student.
4. Assignment-type E-Content entries support issue date, deadline, maximum marks and student solution uploads. Faculty can review submissions, award marks and add feedback.

The supplied archive did not contain a separate Assignment Management module or a subject-enrollment table. To avoid inventing duplicate legacy modules, assignment question resources and submissions are integrated with E-Content using `assignment_submissions`; subject visibility is derived from the existing subject semester plus the student's semester/division.

## 4. Placement workflow

- Admin can create, edit, delete and report on drives and grant faculty placement permissions.
- A faculty member without permission sees the drive list but cannot create or manage drives.
- Authorized faculty can manage only drives they created.
- Students see available drives, receive server-side eligibility checks, cannot submit duplicate applications, and can track application status.
- Admin can export all applications or filter XLSX exports by semester, division, status and application date. Authorized faculty can export an individual drive they own.

## 5. University email generation

Student email addresses are generated as `firstname.lastname@marwadiuniversity.ac.in`; faculty addresses are generated as `firstname@marwadiuniversity.edu.in`. Names are normalized and existing addresses are checked before a numeric suffix is added. This stores an address in the project database only; it does not provision or activate a Microsoft 365 / Google Workspace mailbox.

## 6. Validation notes / known integration boundaries

- PHP files were syntax-checked with PHP 8.4.24. A live MySQL integration test could not be run in this environment because no database server and credentials were supplied.
- Run the SQL migration against a backup first. The migration targets the schema in the supplied archive and should be applied once.
- The archive's legacy schema does not include a student branch field or a subject enrollment mapping; placement branch eligibility is therefore scoped to this Computer Engineering department and subject access is scoped by semester/division.
- XLSX export requires `composer install` and a PHP environment compatible with the installed PhpSpreadsheet version.
- Web server access rules in `.htaccess` protect private learning files and student assignment submissions from direct URL access. If using Nginx, configure equivalent deny rules for those upload directories.

## 7. Repair pass (2026-11-25)

- Corrected the trailing comma in the `placement_drives` table definition in `database_update.sql`, which caused the migration to fail with a SQL syntax error.
- Aligned the application theme with the supplied `assets/images/marwadi-logo.svg`: navy `#12365A`, teal `#087F8C`, and gold `#D6A84B` across the shared stylesheet and legacy inline styles.
- Updated the student placement hero gradient and pale teal active-state background to match the logo palette.
- Updated the login role-switch JavaScript to receive the click event explicitly rather than relying on the browser's implicit global `event` variable.
- Re-ran PHP CLI syntax validation on all 67 PHP files; all passed. Re-validated the ZIP archive successfully.

A PHP syntax pass does not prove live MySQL compatibility or page behavior. The project still needs to be tested against the user's local XAMPP/MySQL database after importing the migration and installing Composer dependencies.
