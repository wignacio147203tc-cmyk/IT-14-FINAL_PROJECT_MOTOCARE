# MotoCare

Smart Motorshop Service, Queue, and Maintenance Management System for **Dike Garage**, Purok 9, San Miguel, Tagum City.
BS Information Technology, IT - 14 (Catolico, Ignacio).

Built with **Laravel 13 (PHP 8.5)**, Blade, Tailwind CSS 4, and MySQL (SQLite also works for development).

## First-time setup (after cloning)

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

## Tests

`php artisan test` runs 13 tests: the full visit flow, capacity and double booking, walk-ins, queue estimates, PMS reminders, CSV import validation, profile and password changes, role-based access, and a render check of every screen for each role.
