# MotoCare user stories

These are the user stories for the GitHub Issues and the Project board (Kanban: To do, In progress, Done).
`docs/github-setup.ps1` creates one issue per story. Stories marked **Done** are closed after they are created, and the board's built-in "Item closed" rule moves them to Done.

| # | Story | Label | Status |
|---|---|---|---|
| 1 | Login and roles | auth | Done |
| 2 | Rider registration | auth | Done |
| 3 | Motorcycle profiles | core | Done |
| 4 | Online booking with slot capacity | logic | Done |
| 5 | Digital queue and wait estimate | logic | Done |
| 6 | Check-in and job orders | core | Done |
| 7 | Mechanic work updates | core | Done |
| 8 | Billing, payment and receipt | logic | Done |
| 9 | Maintenance history and PMS reminders | logic | Done |
| 10 | Service catalog CSV/Excel import | import | Done |
| 11 | Reports, dashboard and audit log | core | Done |
| 12 | My Profile and password change | auth | Done |
| 13 | Docker setup | devops | Done |
| 14 | Automated tests and CI | devops | Done |
| 15 | Real email reminders and forgot password | final | To do |
| 16 | Dashboard charts and report export | final | To do |
| 17 | Release and online deployment | final | To do |

---

### 1. Login and roles
As a **shop user**, I want to log in with my email and password so that I only see the pages for my role.
- Passwords are stored hashed; login is throttled after repeated failures.
- Roles: Admin / Cashier, Mechanic, Customer. Deactivated accounts cannot log in.
- Opening another role's page by typing its URL returns 403 Forbidden.

### 2. Rider registration
As a **rider**, I want to create my own account so that I can book services online.
- Name, email (unique), mobile number and password (at least 8 characters, confirmed) are required.
- New accounts are always Customers.

### 3. Motorcycle profiles
As a **rider**, I want to add my motorcycles so that I can book them and keep their history.
- Plate number is unique; make, model, year and odometer are saved.
- The odometer cannot be set lower than the last reading. Riders see only their own motorcycles.

### 4. Online booking with slot capacity
As a **rider**, I want to book a date and hourly slot so that I do not have to wait at the shop.
- Each slot takes as many motorcycles as there are active mechanics.
- Full or past slots are blocked and the next open slot is suggested.
- One active booking per motorcycle per day; bookings from today up to 30 days ahead.
- The rider can reschedule or cancel, and gets a queue number.

### 5. Digital queue and wait estimate
As a **rider**, I want to see my place in the queue and estimated wait so that I know when to come.
- Wait = service minutes of everyone ahead ÷ mechanics on duty; jobs in progress count as half done.
- The live queue board refreshes every 30 seconds. Walk-ins join the same queue.

### 6. Check-in and job orders
As the **admin**, I want checking a rider in to open a job order so that the work is recorded.
- Check-in assigns the least busy mechanic and adds the booked service as a line item.
- No-shows can be marked. Walk-ins with a new plate create the customer and motorcycle on the spot.

### 7. Mechanic work updates
As a **mechanic**, I want to update my assigned jobs so that the shop knows the status.
- Status: Pending, In Progress, On Hold, Completed. Only the assigned mechanic or admin can update.
- Completing requires diagnosis, work performed and an odometer reading not lower than the last one.

### 8. Billing, payment and receipt
As the **cashier**, I want the bill computed from the job order so that totals are always right.
- Total = labor + Σ (quantity × unit price). Only completed jobs can be billed, once.
- Cash tendered must cover the total. Paid jobs are locked. A receipt can be printed.

### 9. Maintenance history and PMS reminders
As a **rider**, I want to be reminded before my next PMS so that my motorcycle stays in good condition.
- Completing a job saves the history and the next due date and km, whichever comes first.
- A daily 7:00 AM check sends one reminder when PMS is within 7 days or 300 km.

### 10. Service catalog CSV/Excel import
As the **admin**, I want to upload the price list from a CSV or Excel file so that I do not type it in.
- Required columns are checked; every row is validated and shown in a preview with its errors.
- Bad rows (blank required field, wrong number, duplicate, unknown category) are rejected with the reason; good rows are imported.
- Existing services can be updated or skipped.

### 11. Reports, dashboard and audit log
As the **owner**, I want sales and service reports so that I can manage the business.
- Dashboard shows today's bookings, active jobs, sales, mechanic workload and upcoming PMS.
- Printable sales and service report for a date range. Critical actions are logged by user and time.

### 12. My Profile and password change
As a **user**, I want to edit my own details and change my password.
- Name, email and mobile number can be changed; role and status cannot.
- The current password is required to change it.

### 13. Docker setup
As a **developer**, I want `docker compose up` to start the app and database so that it runs on any computer.
- Dockerfile for the web app; docker-compose.yml with the app, MariaDB and the scheduler.
- Tables are created and demo data loaded on first start.

### 14. Automated tests and CI
As a **developer**, I want tests to run on every push so that mistakes are caught early.
- PHPUnit tests for every logic feature, including the edge cases in the README.
- GitHub Actions runs the tests on SQLite and MariaDB and checks `docker compose up`.

### 15. Real email reminders and forgot password (Final)
As a **rider**, I want PMS reminders by email and a way to reset a forgotten password.

### 16. Dashboard charts and report export (Final)
As the **owner**, I want charts and PDF/Excel export of reports.

### 17. Release and online deployment (Final)
As the **team**, we want a tagged release deployed online with secrets kept out of the code.
