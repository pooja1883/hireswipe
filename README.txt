====================================================================
HireSwipe — PHP 8 + MySQL (PDO) Recruitment Web Application
====================================================================

1. EXTRACTING & RUNNING WITH XAMPP (localhost/HireSwipe/)
   a) Extract `HireSwipe_Fixed_Complete.zip` so you have the `HireSwipe/` folder.
   b) Move `HireSwipe/` into XAMPP's `htdocs` folder:
      - Windows: C:\xampp\htdocs\HireSwipe
      - macOS:   /Applications/XAMPP/htdocs/HireSwipe
   c) Start Apache and MySQL in the XAMPP Control Panel.
   d) Open http://localhost/HireSwipe/ in your browser.

2. IMPORTING THE DATABASE USING PHPMYADMIN
   a) Open http://localhost/phpmyadmin in your browser.
   b) Click "Import", select `HireSwipe/database/hireswipe.sql`, and click "Import".
   c) Existing tables and records are preserved; `notification_preferences` and
      `otp_verifications` store user preferences and OTP verification state.

3. MOBILE OTP LOGIN (DEV / TESTING FIXED OTP: 123456)
   - Select the "Mobile OTP" tab on index.php.
   - Enter a registered mobile number (e.g., `9876543210` for Employer or
     `9876543211` for Job Seeker) and click "Send OTP".
   - Enter `123456` (configured via `HS_DEV_FIXED_OTP` in `config/db.php`)
     and click "Verify OTP".
   - No external SMS gateway or API keys are required.
