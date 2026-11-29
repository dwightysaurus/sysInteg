# University Online Student Registration Portal with an Integrated Cashiering System

ITEC 116 Final Project. The project has two separate web apps, and each has its own MySQL database. The two apps talk to each other only through a JSON REST API.

| App | Folder | Who uses it | Database |
|---|---|---|---|
| **Registration Portal** | this folder | Students, registrars | `registration_portal` |
| **Cashiering System** | `cashiering-system/` | Cashiers | `cashiering_system` |

Stack: PHP 8 + MySQL (XAMPP), HTML/CSS/JavaScript, JSON REST API.

## Setup (XAMPP)

1. Put this folder at `C:\xampp\htdocs\registration-portal`. If you cloned it from GitHub under a different name, rename the folder.
2. In the XAMPP Control Panel, start **Apache** and **MySQL**.
3. Open phpMyAdmin (http://localhost/phpmyadmin), go to **Import**, choose **`database/complete_setup.sql`**, and click **Import**.
   This one file creates **both** databases (`registration_portal` and `cashiering_system`) with all tables and sample data.
   Import it again any time you want to reset all data. Warning: this deletes all existing enrollments and payments.

   The two separate files (`database/registration_portal.sql` and `database/cashiering_system.sql`) are still there if you only need to reset one database.
4. Open the apps:
   - Registration Portal: http://localhost/registration-portal/
   - Cashiering System: http://localhost/registration-portal/cashiering-system/

If MySQL has a password, set `db.pass` in **both** `config.php` files. The system works even if the PHP **curl** extension is off. If Apache uses a port other than 80 (for example 8080), add `:8080` after `localhost` in the URLs in both `config.php` files.

### Test accounts
| Role | Where | Email | Password |
|---|---|---|---|
| Student | Portal | student@ecd.edu.ph | student123 |
| Student | Portal | juan@ecd.edu.ph | student123 |
| Registrar | Portal | registrar@ecd.edu.ph | registrar123 |
| Cashier | Cashiering System | cashier@ecd.edu.ph | cashier123 |

If a cashier logs in on the Portal, they are sent to the Cashiering System.

## Features

**Registration Portal**
- Login with role-based access: students and registrars each see only their own pages.
- Student: 4-step enrollment (select subjects, review, fee assessment, payment status). The status updates on its own every 5 seconds.
- Blocks more than 21 units, duplicate sections and full sections. The unit limit comes from the `settings` table.
- Submitting saves the enrollment first and then sends it to Cashiering. If Cashiering is down, the student sees Pending with Retry.
- Printable enrollment summary after payment.
- Registrar: monitor enrollments, retry failed syncs, manage sections (capacity, open/close, add) and courses.

**Cashiering System**
- Cashier login. Students and registrars have no account here.
- Fee assessments list with Unpaid/Paid filters, search, and today's totals.
- Record a payment (Cash, GCash or Card). The system computes change, issues an OR number, and updates the Portal right away.
- Zero, negative and short amounts are rejected, and so is paying twice. The database also has a `CHECK (amount_paid > 0)` rule.
- Printable official receipt.
- Settings: fee rules, an API on/off switch to simulate an outage, and recent activity.

## Folder structure
```
config.php, index.php, api/, lib/, student/, registrar/, partials/, assets/   Registration Portal
database/
  complete_setup.sql        BOTH databases in one file (use this)
  registration_portal.sql   Registration Portal database only
  cashiering_system.sql     Cashiering System database only
cashiering-system/
  config.php, index.php (cashier login), logout.php
  api/assessments.php       API called by the Portal
  cashier/                  assessments list, payment, receipt, settings
  lib/assessments.php       fee and payment rules
API.md        API between the two systems, plus the Portal's own API
TESTING.md    test cases for the 5 requirements
DEMO.md       script for the live demonstration
```

## How the two systems connect
1. A student submits an enrollment. The Portal sends `POST cashiering-system/api/assessments.php`, and Cashiering returns the itemized fees.
2. The cashier records the payment. Cashiering calls `POST api/cashiering-callback.php` on the Portal, and the student sees Paid with the OR number.
3. If step 2's call fails, the Portal still picks up the payment by checking `GET assessments.php?enrollment_ref=…` every 5 seconds.

Both directions use the header `X-API-Key`. Its value must be the same in both `config.php` files. Full details are in `API.md`.

## Notes
- Sample data only; payments are simulated.
- Passwords are hashed with bcrypt. All queries use prepared statements. Cashier forms have CSRF protection.
- Fee rules live in the Cashiering System (Settings screen), not in the Portal.
