HireSwipe v2 — XAMPP / PHP 8.1+ / MySQL-compatible database
==========================================================
1. Extract the ZIP. Copy the HireSwipe folder to C:\xampp\htdocs\HireSwipe
   (or /Applications/XAMPP/htdocs/HireSwipe on macOS). Backup your previous
   project folder first; this is a complete replacement version.
2. Start Apache and MySQL in the XAMPP control panel.
3. Open http://localhost/phpmyadmin, Import, choose database/hireswipe.sql.
   Import this ONE SQL file. It creates the new hireswipe_demo database with
   demo data. Your original hireswipe and hireswipe_v2 databases are not modified or migrated.
   Do not import into an existing old schema by changing USE.
4. Open http://localhost/HireSwipe/
   Default config/db.php: host 127.0.0.1, port 3306, database hireswipe_demo,
   username root, password blank. Edit values if your installation differs.
   PHP extensions PDO MySQL, mbstring, fileinfo required. Zip for DOCX.
   Apache must honor .htaccess (AllowOverride All) to protect uploads/config.

Demo logins (all passwords: Password@123)
  Employer:    pooja@acme.com
  Job seeker:  pooja@example.com
  Admin:       admin@hireswipe.local
  Other seekers: priya@example.com, rohan@example.com,
                 neha@example.com, kabir@example.com

Local mobile OTP: 123456, sample accounts only; employer 9876543210,
seeker 9876543211. No SMS is sent. Disabled for non-loopback requests,
and can be disabled completely with HS_DEMO_MODE=0. Social login removed.

Password recovery:
  Local demo writes an actual one-time reset link to a file in PHP's
  system temporary directory, under hireswipe-local-mail, outside web root.
  Find PHP's temp directory with XAMPP's php.exe -r "echo sys_get_temp_dir();"
  Open the .txt file corresponding to the requested email (the file is
  named SHA256 of the email; open the most recently modified file).
  Copy its reset URL into the browser. It expires after 30 minutes and
  cannot be reused. This is a development mailbox, not actual email.
  On a deployed server, set HS_DEMO_MODE=0, HS_RESET_BASE_URL to your HTTPS
  project URL and configure PHP mail transport. No external SMS/OAuth
  provider is included. Change demo credentials and remove test accounts.
  Set a dedicated DB user/password for any public installation.

Upload folders included and auto-created if needed. Verify Apache/PHP
has write access. Resume access uses authenticated download and .htaccess.
2 MB images, 5 MB resumes. File types validated. Test with your own PDF.

Recruitment flow:
  Employer Jobs -> View applicants -> status/update, CV, invitations.
  Employer Search -> Invite candidate. Seeker Apply -> Invitations -> Accept
  -> Applied. Job list -> Save job, Saved jobs. Employer Jobs -> close/reopen
  (deadline must be valid; edit it before reopening). Closed jobs are archived.
  Interviews -> Schedule, choose future IST date/time and actual meeting URL
  for video calls or venue for in-person. Change status, reschedule or cancel.
  Join opens the provided URL; no integrated video service. Seed meetings
  deliberately have no invented meeting links. Applicant page exports CSV.
  Admin login -> account moderation and summary dashboard.

Expanded dataset: 20 users (4 employers, 15 job seekers, 1 admin), 21 jobs,
34 applications, 15 invitations, 16 interviews, 16 saved jobs, 66 notifications,
and 5 downloadable fictional PDF resumes. See DEMO_DATA.txt for all logins.

Testing: see TESTING.txt.
