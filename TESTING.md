# Test Cases

For the testers (Cruz, Vallejos). Each test case checks one requirement from the proposal. Run at least three, or all five. Fill in **Actual result** and **Pass/Fail** while testing.

## Before testing
1. Start Apache and MySQL in XAMPP.
2. Reset the data. In phpMyAdmin, import `database/registration_portal.sql` and `database/cashiering_system.sql` again.
3. Open two browser windows:
   - **Window A** (normal) for the student or registrar: http://localhost/registration-portal/
   - **Window B** for the cashier: http://localhost/registration-portal/cashiering-system/

   Use an **incognito window** whenever you need a second student logged in at the same time.

---

## TC-01: Unit limit and duplicate section (Requirement 1)

| | |
|---|---|
| **Account** | student@ecd.edu.ph / student123 |
| **Steps** | 1. Log in, then click **Start enrollment**.<br>2. Click **Add** on ITEC 101, ITEC 100, ITEC 106, ITEC 105, ITEC 102, ITEC 107 and GEED 20 (21 units).<br>3. Click **Add** on NSTP 2 (this would be the 22nd unit or more).<br>4. Click **Added** on ITEC 101 (adding the same section again).<br>5. In phpMyAdmin, open `registration_portal` → `enrollment_subjects`. |
| **Expected result** | Step 2: "Total units: 21 / 21".<br>Step 3: "⚠ Maximum of 21 units" appears, and NSTP 2 is not added.<br>Step 4: "⚠ This section is already added." appears.<br>Step 5: exactly 7 rows. NSTP 2 (section 9) is not there, and ITEC 101 is not there twice. |
| **Actual result** | |
| **Pass / Fail** | |

## TC-02: Fee assessment in both systems (Requirement 2)

| | |
|---|---|
| **Account** | student@ecd.edu.ph (Window A), cashier@ecd.edu.ph / cashier123 (Window B) |
| **Steps** | 1. Reset the data. As the student, add ITEC 101, ITEC 100, ITEC 106, ITEC 105 and ITEC 102 (15 units).<br>2. Click **Continue to review** → **Submit enrollment** → **Submit**.<br>3. Write down the fees shown on the student's Fee assessment screen.<br>4. In Window B, log in as the cashier and open the new assessment. |
| **Expected result** | Student screen: Tuition (₱150 × 15 units) ₱2,250.00, Laboratory fee ₱1,200.00, Miscellaneous fees ₱1,850.00, **Total ₱5,300.00**, Status Unpaid, and the note "Assessment received from the Cashiering System."<br>Cashier screen: the same items and the same total ₱5,300.00. |
| **Actual result** | |
| **Pass / Fail** | |

## TC-03: Payment changes Pending to Paid with an OR number (Requirement 3)

| | |
|---|---|
| **Account** | Continue from TC-02 |
| **Steps** | 1. Student: click **Proceed to payment status**. The status shows **Pending**.<br>2. Cashier: on the assessment, type `0` as the amount, then click **Record payment** → **Record payment**.<br>3. Type `-100` and try again.<br>4. Type `5000` (less than the total) and try again.<br>4b. Type `12345657` (way too high) and try again.<br>5. Type `6000`, keep the method as Cash, and click **Record payment** → **Record payment**.<br>6. Look at the student's window (wait up to 5 seconds, or refresh). |
| **Expected result** | Steps 2–3: "⚠ Amount must be greater than zero." The confirm dialog does not open, and no payment is saved.<br>Step 4: "⚠ Amount is less than the total due (₱5,300.00)."<br>Step 4b: "⚠ Amount is too high (change would be ₱12,340,357.00). Check the amount." Cash change must be below ₱1,000.<br>Step 5: "Payment recorded. OR number OR-2026-000001. Change: ₱700.00." Portal shows **✓ Updated**.<br>Step 6: **You're enrolled!** with the Enrolled and Paid badges, Amount paid ₱5,300.00, and the same OR number. |
| **Actual result** | |
| **Pass / Fail** | |

## TC-04: Cashiering System unavailable (Requirement 4)

| | |
|---|---|
| **Account** | cashier (Window B), juan@ecd.edu.ph / student123 (incognito window) |
| **Steps** | 1. Cashier: go to **Settings** → **Simulate outage (turn API off)**.<br>2. As Juan: add ITEC 107, then Continue to review → Submit enrollment → Submit.<br>3. In phpMyAdmin, open `registration_portal` → `enrollments`.<br>4. As Juan, click **Retry** while the API is still off.<br>5. Cashier: Settings → **Bring API back online**.<br>6. As Juan, click **Retry**. |
| **Expected result** | Step 2: no error page. Instead: "Your enrollment is saved. Payment status will update once the Cashiering System is available." with a **Pending** badge and a **Retry** button.<br>Step 3: Juan's row exists with `status = submitted` and `sync_status = failed`.<br>Step 4: still Pending, and the message says it is still unavailable.<br>Step 6: the Payment status shows the amount (₱3,500.00), and the assessment appears on the cashier's list. |
| **Actual result** | |
| **Pass / Fail** | |

## TC-05: Each role sees only its own screens (Requirement 5)

| | |
|---|---|
| **Accounts** | one per role |
| **Steps** | 0a. Log in with `nobody@ecd.edu.ph` / `student123`.<br>0b. Log in with `student@ecd.edu.ph` / `wrongpass`.<br>1. Log in to the Portal as the student. Check where you land.<br>2. While logged in as the student, open http://localhost/registration-portal/registrar/index.php<br>3. While logged in as the student, open http://localhost/registration-portal/cashiering-system/cashier/index.php<br>4. Log out. Log in to the Portal as the registrar, then open http://localhost/registration-portal/student/dashboard.php<br>5. Log out. Log in to the Portal as the cashier (cashier@ecd.edu.ph / cashier123). |
| **Expected result** | Step 0a: only the Email field turns red: "⚠ No account found with this email."<br>Step 0b: only the Password field turns red: "⚠ Incorrect password. Please try again."<br>Step 1: Student dashboard.<br>Step 2: **Access denied**: "This page is for registrar accounts only."<br>Step 3: Cashier login page with "Please log in with a cashier account."<br>Step 4: Registrar lands on the Registrar page. The student page shows **Access denied**.<br>Step 5: Sent to the Cashiering System. |
| **Actual result** | |
| **Pass / Fail** | |

---

## Issue log ("fix one issue")

Write down any problem you find, who fixed it, and how you checked the fix.

| # | Test case | What happened | Expected | Fixed by / how | Re-tested (Pass/Fail) |
|---|---|---|---|---|---|
| 1 | | | | | |
| 2 | | | | | |
