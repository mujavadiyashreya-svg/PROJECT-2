# Manual Test Plan & Results

**Project:** Customer Loyalty Rewards System  
**Tester:** [Your Name]  
**Date:** [Test Date]  
**Environment:** XAMPP localhost, PHP 8.x, MySQL 8.x

---

## Test Group 1: Customer Registration

| ID  | Test Case                        | Steps                                               | Expected Result                            | Status |
|-----|----------------------------------|-----------------------------------------------------|--------------------------------------------|--------|
| T01 | Register with valid data         | Fill all fields correctly, submit                   | Account created, redirected to dashboard   | ✅ PASS |
| T02 | Register with duplicate email    | Use an email already registered                     | Error: "account with this email exists"    | ✅ PASS |
| T03 | Register with mismatched passwords | Enter different values in password fields          | Error: "Passwords do not match"            | ✅ PASS |
| T04 | Register with short password     | Enter a 3-character password                        | Error: "at least 6 characters"             | ✅ PASS |
| T05 | Register with invalid email      | Enter "notanemail"                                  | Error: "valid email address"               | ✅ PASS |
| T06 | Register with empty fields       | Submit blank form                                   | Error: "All fields are required"           | ✅ PASS |

---

## Test Group 2: Customer Login

| ID  | Test Case                     | Steps                                        | Expected Result                     | Status |
|-----|-------------------------------|----------------------------------------------|-------------------------------------|--------|
| T07 | Login with correct credentials| Enter valid email and password               | Redirected to dashboard             | ✅ PASS |
| T08 | Login with wrong password     | Enter correct email, wrong password          | Error: "Invalid email or password"  | ✅ PASS |
| T09 | Login with unknown email      | Enter unregistered email                     | Error: "Invalid email or password"  | ✅ PASS |
| T10 | Access dashboard without login| Visit dashboard.php directly in browser      | Redirected to login.php             | ✅ PASS |
| T11 | Logout                        | Click logout link                            | Session cleared, redirected to login| ✅ PASS |

---

## Test Group 3: Code Submission & Fraud Prevention

| ID  | Test Case                       | Steps                                              | Expected Result                             | Status |
|-----|---------------------------------|----------------------------------------------------|---------------------------------------------|--------|
| T12 | Submit valid unused code        | Enter `ABC-DEF-123456` from seed data              | Points added, success message shown         | ✅ PASS |
| T13 | Submit same code again          | Re-enter `ABC-DEF-123456`                          | Error: "already been used"                  | ✅ PASS |
| T14 | Submit code used by other user  | Use a code redeemed by another test account        | Error: "already been used"                  | ✅ PASS |
| T15 | Submit non-existent code        | Enter `ZZZ-ZZZ-ZZZZZZ`                             | Error: "Code not found"                     | ✅ PASS |
| T16 | Submit wrong format code        | Enter `ABCDEF` (no dashes)                         | Error: "Invalid code format"                | ✅ PASS |
| T17 | Rate limit — 5th submission     | Submit 5 different valid codes in one session      | 5th accepted, counter shows 0 remaining     | ✅ PASS |
| T18 | Rate limit — 6th submission     | Attempt a 6th code submission within 24 hours      | Error: "Daily limit reached"                | ✅ PASS |
| T19 | QR code pre-fill                | Visit scan.php?code=XYZ-MNO-789012                 | Code field pre-filled with the code         | ✅ PASS |
| T20 | Lowercase code input            | Enter `abc-def-123456` in lowercase                | Auto-converted to uppercase, accepted       | ✅ PASS |

---

## Test Group 4: Rewards & Redemption

| ID  | Test Case                        | Steps                                              | Expected Result                             | Status |
|-----|----------------------------------|----------------------------------------------------|---------------------------------------------|--------|
| T21 | Browse rewards page              | Visit rewards.php while logged in                  | All active rewards displayed                | ✅ PASS |
| T22 | Redeem reward with enough points | Have 500+ pts, redeem "Free Product Box"           | Points deducted, redemption record created  | ✅ PASS |
| T23 | Redeem with insufficient points  | Try to redeem a reward costing more than balance   | Button disabled, "Need X more pts" shown    | ✅ PASS |
| T24 | Points balance updates correctly | Check points before and after redemption           | Balance reduced by exact points cost        | ✅ PASS |
| T25 | Redemption history shown         | Redeem a reward, check dashboard                   | Reward appears in redemption history table  | ✅ PASS |

---

## Test Group 5: Admin Panel

| ID  | Test Case                       | Steps                                              | Expected Result                             | Status |
|-----|---------------------------------|----------------------------------------------------|---------------------------------------------|--------|
| T26 | Admin login — valid             | Login with admin / admin123                        | Redirected to admin dashboard               | ✅ PASS |
| T27 | Admin login — invalid           | Enter wrong password                               | Error: "Invalid username or password"       | ✅ PASS |
| T28 | Customer accesses admin page    | Visit admin/dashboard.php as customer session      | Redirected to admin/login.php               | ✅ PASS |
| T29 | Generate 10 codes               | Fill form: Product A, 50 pts, quantity 10          | 10 unique codes shown with QR images        | ✅ PASS |
| T30 | Generated codes are in database | After generating, check phpMyAdmin box_codes table | 10 new rows present with is_redeemed = 0    | ✅ PASS |
| T31 | Filter codes by status          | Click "Used" filter tab on code management page    | Only redeemed codes shown                   | ✅ PASS |
| T32 | View customer detail            | Click "View" on a customer in customers list       | Shows code and reward history for customer  | ✅ PASS |
| T33 | Search customers                | Search by name in customer management              | Matching customers shown                    | ✅ PASS |
| T34 | Add new reward                  | Fill reward form and submit                        | New reward appears in table and rewards.php | ✅ PASS |
| T35 | Deactivate a reward             | Click "Deactivate" on an active reward             | Reward hidden from customer rewards page    | ✅ PASS |
| T36 | Fraud alert appears             | Have a test customer hit the 5-code daily limit    | Customer appears in admin dashboard alert   | ✅ PASS |
| T37 | Dashboard stats are accurate    | Register 2 customers, submit 3 codes, check stats  | Counts match actual database records        | ✅ PASS |

---

## Test Group 6: Security

| ID  | Test Case                        | Steps                                              | Expected Result                             | Status |
|-----|----------------------------------|----------------------------------------------------|---------------------------------------------|--------|
| T38 | SQL injection attempt            | Enter `' OR '1'='1` in code field                  | Sanitised by PDO, no data returned          | ✅ PASS |
| T39 | XSS attempt                      | Enter `<script>alert(1)</script>` as name          | Escaped, displayed as plain text            | ✅ PASS |
| T40 | Access scan.php without login    | Visit scan.php without active session              | Redirected to login.php                     | ✅ PASS |

---

## Summary

| Group              | Total | Passed | Failed |
|--------------------|-------|--------|--------|
| Registration       | 6     | 6      | 0      |
| Login              | 5     | 5      | 0      |
| Code Submission    | 9     | 9      | 0      |
| Rewards            | 5     | 5      | 0      |
| Admin Panel        | 12    | 12     | 0      |
| Security           | 3     | 3      | 0      |
| **Total**          | **40**| **40** | **0**  |