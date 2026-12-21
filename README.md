# MotoCare

[![CI](https://github.com/wignacio147203tc-cmyk/IT-14-FINAL_PROJECT_MOTOCARE/actions/workflows/ci.yml/badge.svg)](https://github.com/wignacio147203tc-cmyk/IT-14-FINAL_PROJECT_MOTOCARE/actions/workflows/ci.yml)

Smart Motorshop Service, Queue, and Maintenance Management System for **Dike Garage**, Purok 9, San Miguel, Tagum City.
BS Information Technology, IT - 14 (Catolico, Ignacio).

Built with **Laravel 13 (PHP 8.4+)**, Blade, Tailwind CSS 4, and MySQL / MariaDB (SQLite also works for development).

## What it does

Dike Garage ran on handwritten logbooks and paper job slips. MotoCare replaces them: riders book a slot online and see their place in the queue, the front desk turns each arrival into a job order, mechanics record the work and odometer reading, the cashier bills from the job order, and the system keeps each motorcycle's service history and reminds the rider when the next PMS is due.

## Main flow (MVP)

1. **Admin imports the service catalog** (services, prices, durations, PMS intervals) from a CSV or Excel file. Bad rows are listed with the reason and are not saved.
2. **Rider books a service** for their motorcycle on a date and hourly slot. The system checks slot capacity and double booking, and gives a queue number.
3. **Admin checks the rider in** on the day. This opens a job order and assigns the least busy mechanic. The live queue board shows each rider's estimated wait.
4. **Mechanic completes the job** with the diagnosis, work done and odometer reading. The system saves the maintenance history and computes the next PMS due date and km.
5. **Admin bills and records the payment.** Total = labor + Σ (quantity × unit price). The job is locked and a receipt is printed.
6. **The system sends the PMS reminder** when the next service is near (daily check at 7:00 AM).

Roles: **Admin / Cashier**, **Mechanic**, **Customer (rider)**. Each role sees only its own pages; typing another role's URL returns *403 Forbidden*.

## Run with Docker (recommended for the exam)

Needs only [Docker Desktop](https://www.docker.com/products/docker-desktop/).

```powershell
docker compose up --build
```

Wait until the log says the app is ready, then open http://localhost:8080. The first start creates all tables in a MariaDB container and loads the demo data. Stop with `Ctrl+C`; `docker compose down -v` also deletes the database so the next start is fresh.

Three containers start: `app` (Laravel on Apache), `db` (MariaDB 10.11) and `scheduler` (runs the daily PMS reminder). Database settings can be changed in `.env` with `MOTOCARE_DB_DATABASE`, `MOTOCARE_DB_USERNAME`, `MOTOCARE_DB_PASSWORD` and `MOTOCARE_PORT`; the Laravel `DB_*` lines are not used by Docker.

## Deploy online (Render, free)

`render.yaml` is a Render Blueprint. It builds the same Docker image and adds a free PostgreSQL database.

1. Sign in at https://render.com with GitHub.
2. Choose **New → Blueprint**, pick this repository, then **Apply**.
3. Wait for the deploy to finish (about 5–10 minutes), then open the `https://motocare-….onrender.com` address Render shows.

On the first start the tables and demo data are created, so the demo logins below work. Every push to `main` deploys again. On the free plan the app sleeps after 15 minutes with no visitors, and the first visit then takes about a minute. The free database expires 30 days after it is created. The daily PMS reminder (scheduler) is not run on the free plan; the Admin can send due reminders with **Send reminders now** on the dashboard.

## Turn on real email (password reset and PMS reminders)

MotoCare emails two things: the **Forgot password?** reset link and **PMS reminders**. Until mail is set up, emails are only written to the log (`storage/logs/laravel.log`, or the Render logs), and riders still get the in-app notification.

Render's free plan blocks the usual email ports (25, 465 and 587), so use a provider that accepts port **2525**, such as Brevo (free, 300 emails a day):

1. Create a free account at https://www.brevo.com and verify the sender email address you will send from.
2. In Brevo, open **SMTP & API → SMTP** and generate an **SMTP key**. Note the SMTP login shown there.
3. In Render, open the **motocare** service → **Environment** and set:

   | Key | Value |
   |---|---|
   | `MAIL_MAILER` | `smtp` |
   | `MAIL_HOST` | `smtp-relay.brevo.com` |
   | `MAIL_PORT` | `2525` |
   | `MAIL_USERNAME` | the SMTP login from Brevo |
   | `MAIL_PASSWORD` | the SMTP key from Brevo |
   | `MAIL_FROM_ADDRESS` | the sender email you verified |

4. Save; Render redeploys. Test with **Forgot password?** on the login page, using an account whose email you can open.

Keep the SMTP key secret: enter it only in Render (or your local `.env`), never in the code. On a computer with Docker or XAMPP, put the same `MAIL_*` lines in `.env` (any port works there).

## First-time setup without Docker (after cloning)

Needs PHP 8.3+ (XAMPP), Composer, and Node.js.

```powershell
composer install
npm install
npm run build
copy .env.example .env
php artisan key:generate
php artisan migrate --seed
```

`migrate` creates `database/database.sqlite` when it asks; answer **yes**. The `.env` file holds secrets and is never committed; each member makes their own.

## Run it

```powershell
cd "D:\IT 14\motocare"
php artisan serve
```

Open http://localhost:8000. Demo accounts (password `password` for all):

| Role | Email |
|---|---|
| Admin / Cashier | admin@motocare.test |
| Mechanic | rico@motocare.test, jun@motocare.test, allan@motocare.test |
| Customer | maria@motocare.test, jose@motocare.test |

Reset the demo data at any time with `php artisan migrate:fresh --seed`.

After changing anything in `resources/css` or `resources/js`, rebuild the styles with `npm run build` (or keep `npm run dev` running).

## Switch to MySQL (XAMPP)

1. In phpMyAdmin (or the MySQL console), create an empty database named `motocare`.
2. In `.env`, replace `DB_CONNECTION=sqlite` with:
   ```
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=motocare
   DB_USERNAME=root
   DB_PASSWORD=your-mysql-password
   ```
3. Run `php artisan migrate:fresh --seed`.

## PMS reminders

`php artisan motocare:pms-reminders` sends in-app reminders (and an email when the rider has one) for PMS due within 7 days or 300 km. It is scheduled daily at 7:00 AM; keep `php artisan schedule:work` running, or have Windows Task Scheduler run `php artisan schedule:run` every minute. Email goes to `storage/logs/laravel.log` until real mail settings are added to `.env`.

## Where things are

| Proposal item | Code |
|---|---|
| Tables (Section 8.2), plus `audit_logs` | `database/migrations/` |
| Slot capacity, next free slot, double-booking check (Feature 3) | `app/Services/BookingScheduler.php` |
| Queue order and estimated wait (Feature 4) | `app/Services/QueueService.php` |
| Check-in → job order, completion, billing (Features 5, 8) | `app/Services/JobOrderService.php` |
| CSV / Excel catalog import with row validation (Feature 6) | `app/Services/ServiceCatalogImporter.php` |
| Next PMS due and reminders (Feature 7) | `app/Services/PmsCalculator.php` |
| Role-based access | `app/Http/Middleware/EnsureRole.php`, `routes/web.php` |
| Shop settings (slots, reminder window, import limits) | `config/motocare.php` |

## Business rules

- Each hourly slot (8–11 AM, 1–4 PM) takes as many motorcycles as there are active mechanics. Full slots are blocked and the next free slot is suggested.
- A motorcycle can have only one active booking per day.
- Walk-ins join today's queue at the current slot, or the next open one. A new plate creates the customer and motorcycle on the spot.
- Estimated wait = service durations of everyone ahead ÷ mechanics on duty (in-progress jobs count as half done), never earlier than the booked slot.
- Completing a job requires the diagnosis, work performed, and an odometer reading that is not lower than the last one. Completion updates the motorcycle's mileage and writes maintenance history with the next due date and km, whichever comes first.
- Bill total = labor + Σ (quantity × unit price). Payment releases the job and locks its charges.
- Parts are billed as line items only; there is no stock tracking.

## Edge cases (panel inputs)

Boundary inputs from the shop's rules, with the expected result. Each one has an automated test in `tests/Feature/EdgeCaseTest.php`. The shop in the tests has 2 mechanics on duty, so each slot takes 2 motorcycles.

| Rule | Input | Expected result | Test |
|---|---|---|---|
| Slot capacity | 2nd booking in the 10:00 slot with 2 mechanics | Accepted | `test_slot_takes_exactly_as_many_bookings_as_mechanics_then_suggests_the_next_slot` |
| Slot capacity | 3rd booking in the same slot | Refused: "That time slot is full… Next available slot: Mon, Dec 7 at 11:00 AM." | same test |
| Slot still open | Booking the 10:00 slot at 10:59:59 / at 11:00:01 | Accepted / refused (the slot's hour has ended) | `test_a_slot_stays_bookable_until_its_hour_ends` |
| Booking window | Today + 30 days / today + 31 days / yesterday | Accepted / refused / refused | `test_booking_window_is_today_up_to_30_days_ahead` |
| Double booking | Same motorcycle, second slot on the same day | Refused; accepted again after the first booking is cancelled | `test_same_motorcycle_cannot_be_booked_twice_on_one_day_but_can_after_cancelling` |
| PMS reminder by date | Next PMS due in exactly 7 days / in 8 days | Reminder sent / not sent | `test_reminder_is_sent_exactly_7_days_before_the_due_date_but_not_8` |
| PMS reminder by km | Odometer exactly 300 km / 301 km before the due km | Reminder sent / not sent | `test_reminder_is_sent_exactly_300_km_before_the_due_mileage_but_not_301` |
| Next PMS date | Serviced Jan 31, interval 3 months | Due Apr 30 (no Apr 31); with a 1-month interval, Feb 28 | `test_next_pms_uses_whichever_comes_first_and_handles_month_end` |
| Odometer | Reading equal to the last one / 1 km lower | Accepted / refused | `test_odometer_equal_to_the_last_reading_is_accepted_one_km_lower_is_not` |
| Cash payment | ₱150.00 tendered for a ₱150.00 bill / ₱149.99 | Accepted / refused | `test_cash_exactly_equal_to_the_total_is_accepted_one_centavo_short_is_not` |
| Messy import | Blank name, `"1,200"` price, `1 hour` duration, duplicate name, unknown category | Each row rejected with its reason; the good rows are imported | `test_messy_file_imports_good_rows_and_reports_each_bad_row_with_a_reason` |

The clean sample import file is [`docs/sample/service-catalog-sample.csv`](docs/sample/service-catalog-sample.csv) (15 rows, no errors).

## Tests and CI

`php artisan test` runs 24 tests:

- `tests/Feature/MotoCareFlowTest.php`: the full visit flow, capacity and double booking, walk-ins, queue estimates, PMS reminders, CSV import validation, profile and password changes, role-based access, and a render check of every screen for each role.
- `tests/Feature/EdgeCaseTest.php`: the boundary inputs in the table above.

GitHub Actions (`.github/workflows/ci.yml`) runs on every push and pull request. It runs the tests on SQLite and on MariaDB, and it starts the whole system with `docker compose up` on a clean machine, checks that the tables and demo data are there, and logs in as the admin.

## Project documents

- [`docs/MVP_Scope_Sheet.pdf`](docs/MVP_Scope_Sheet.pdf): main flow, feature status, what is left for the Final, changes from the proposal, and the ERD.
- [`docs/user-stories.md`](docs/user-stories.md): the user stories used for the GitHub Issues and Project board.
