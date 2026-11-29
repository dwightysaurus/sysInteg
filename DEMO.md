# Live Demonstration Script (about 10 minutes)

For Concon, Alipio and Serdon (with all members). Use one laptop connected to the projector.

## 30 minutes before
- Start Apache and MySQL in XAMPP.
- Reset the data. In phpMyAdmin, import `database/registration_portal.sql` and `database/cashiering_system.sql` again.
- Open three browser windows and arrange them side by side:
  - **Student**: http://localhost/registration-portal/ (normal window)
  - **Cashier**: http://localhost/registration-portal/cashiering-system/ (normal window)
  - **Juan**: http://localhost/registration-portal/ (**incognito** window)
- Zoom the browser to 110–125% so the projector is readable.
- Do one full practice run, then reset the data again.

## Script

| Time | Who | What to do | What to say |
|---|---|---|---|
| 0:00 | Presenter 1 | Show the title slide or the README. | "Enrollment and payment are separate today, so students line up twice and staff re-encode data. We built two connected systems: a Registration Portal and a Cashiering System, each with its own database, talking through a JSON REST API." |
| 1:00 | Presenter 2 | **Student window**: log in with a wrong password, then with `student@ecd.edu.ph` / `student123`. | "Wrong login is rejected. Each role lands on its own page." |
| 1:45 | Presenter 2 | Start enrollment. Add 7 subjects to reach 21 units, then click Add on NSTP 2. Click **Added** on ITEC 101. | "Requirement 1: the system blocks more than 21 units and duplicate sections, and nothing is saved." |
| 3:00 | Presenter 2 | Remove GEED 20 and ITEC 107 (15 units left). Continue to review → Submit → confirm. | "Requirement 2: submitting sends the enrollment to the Cashiering System, which returns an itemized assessment: tuition, laboratory and miscellaneous, ₱5,300." |
| 4:00 | Presenter 3 | **Cashier window**: log in with `cashier@ecd.edu.ph` / `cashier123`. Open the assessment. | "The cashier sees the same items and the same total, with no re-encoding." |
| 4:45 | Presenter 3 | Type `0` → Record payment. Then type `6000` → Record payment. | "Requirement 3: zero or negative amounts are rejected. A valid payment computes the change and issues an OR number." |
| 5:30 | Presenter 2 | **Student window**: click Proceed to payment status. It changes on its own to **You're enrolled!** Click **Download summary**. | "The student's status changes from Pending to Paid with the same OR number." |
| 6:30 | Presenter 3 | **Cashier**: Settings → **Simulate outage**. | "Requirement 4: what if the Cashiering System is down?" |
| 7:00 | Presenter 2 | **Juan (incognito)**: log in as `juan@ecd.edu.ph`, add ITEC 107, and submit. | "The enrollment is still saved. Juan sees Pending with a Retry button instead of an error." |
| 7:45 | Presenter 3 | **Cashier**: **Bring API back online**. **Juan**: click **Retry**. | "When Cashiering is back, Retry sends it and the fee assessment appears." |
| 8:30 | Presenter 1 | **Student window**: open `…/registrar/index.php`. Then log out and log in as `registrar@ecd.edu.ph` / `registrar123`. | "Requirement 5: a student can't open the registrar's pages. The registrar can monitor every enrollment, see which are paid, pending or failed, and manage sections." |
| 9:30 | Presenter 1 | Wrap up. | "Four steps for the student, no re-encoding for staff, and enrollment still works even when Cashiering is down." |

## If something goes wrong
- **"Something went wrong on the server"**: MySQL is stopped or the database wasn't imported. Start MySQL, re-import, and refresh.
- **The student page doesn't change to Paid**: click Refresh. The page checks every 5 seconds.
- **Apache won't start**: port 80 is busy (Skype or IIS). Close that app, or see the README notes on ports.
- Have screenshots of each step ready as a backup.
