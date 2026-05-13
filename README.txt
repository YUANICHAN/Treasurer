DEPARTMENT TREASURER MANAGEMENT SYSTEM

Simple beginner-friendly PHP + MySQL system for school department treasury records.
No login/logout is included.

FOLDER STRUCTURE
TREASURER/
  admin/
    dashboard.php
    fees.php
    students.php
    student_entry_form.php
    student_form.php
    transactions.php
    expenditures.php
    events.php
    reports.php
    settings.php
    receipt.php
  assets/
    css/style.css
    js/main.js
  database/
    treasurer_db.sql
  include/
    db.php
    functions.php
    header.php
    sidebar.php
    footer.php
  uploads/
    .gitkeep
  index.php

SETUP IN XAMPP
1. Copy the TREASURER folder to: C:/xampp/htdocs/
2. Open XAMPP and start Apache and MySQL.
3. Open phpMyAdmin: http://localhost/phpmyadmin
4. Create/import the database by importing:
   TREASURER/database/treasurer_db.sql
   Note: for a clean install, import this into an empty treasurer_db database or drop the old treasurer_db first.
5. Check database connection in:
   TREASURER/include/db.php
   Default settings are:
   host: localhost
   username: root
   password: empty
   database: treasurer_db
6. Open the system in browser:
   http://localhost/TREASURER/

MAIN FEATURES
- Dashboard summary with charts
- Fees page for student event payments
- Students page for adding/editing student profiles
- Default unpaid fee rows for every active student and every active event
- Student receipt and print receipt buttons in Fees and Transactions
- Event fee management
- Transactions page for student payments and manual transactions
- Expenditure tracking
- Printable reports
- System settings for receipt header information

NOTES
- Add students from the Students page.
- Add fee events from the Events page.
- The Fees page automatically creates and shows each student as unpaid for every active event until you update the payment.
- Student payments automatically appear in the Transactions page.
- Expenditures are separated from manual expense transactions for clearer department spending records.
- The code uses simple PHP, mysqli, and SQL so it is easier to study and customize.
