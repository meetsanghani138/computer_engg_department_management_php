CEDMS PATCH - FACULTY DASHBOARD AND DATABASE COMPATIBILITY

1. Replace your existing CEDMS folder with the CEDMS_FINAL folder from this ZIP.
   Keep a backup of your current folder and database before replacing files.
2. Start Apache and MySQL in XAMPP.
3. Open http://localhost/CEDMS_FINAL/sync_database.php once (or rename the extracted
   CEDMS_FINAL folder to CEDMS and use http://localhost/CEDMS/sync_database.php).
   This runs the existing database synchronizer. The config/db.php also creates
   missing compatibility tables/columns safely when pages connect.
4. Sign out, then sign in again using the correct role tab. Student login redirects
   to auth/student_portal.php; Faculty login redirects to faculty/dashboard.php.
5. Faculty account creation is Admin-only. Open Faculty > Add Faculty, complete the
   form, select assigned subjects/division, and click Add Faculty at the bottom.

FIXES INCLUDED
- Added dedicated dynamic Faculty dashboard and faculty navigation.
- Fixed Faculty login redirection and dashboard role routing.
- Added idempotent compatibility schema for faculty_subjects, placement_drives,
  placement_applications.drive_id, e_contents, assignments and assignment_submissions.
- Added database compatibility columns used by placement eligibility checks.
- Kept existing placement tables and records; no DROP/TRUNCATE statements are used.
- Improved Add Faculty form layout and visible Add Faculty submit action.
- Updated application colors to maroon, gold and teal inspired by the university logo.
- Existing student login path remains the Student Portal; Faculty-only links are
  hidden from Student navigation and Admin-only routes remain role-protected.

IMPORTANT
- The PHP files were checked with PHP's syntax linter. This is not a live MySQL/XAMPP
  integration test because the local database credentials and your running MySQL
  instance are not available in this environment.
- If your XAMPP database uses a password, update config/db.php connection credentials.
- Change the default faculty password after first login.
