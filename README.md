# Pharmacy & Clinic Management System

A web-based management system for a pharmacy and small clinic, built with Laravel. It helps staff manage patients, doctor visits, prescriptions, pharmacy stock, sales, debts, and trust-held money (Amanat) from a single, role-aware interface.

## Features

- **Dashboard** — Admin overview of key income and activity metrics with charts.
- **Patients** — Register and manage patient records and visit history.
- **Doctor / Visits** — Record visits, consultation fees, prescriptions, and printable visit papers.
- **Products & Stock** — Manage products, receive batches, track expiry/low stock, and discard or write off stock with movement records.
- **Sales** — Point-of-sale flow with product search/quote, batch-aware stock deduction, and sale records.
- **Debts** — Track patient debts and payments with clear remaining balances.
- **Amanat (Trust Money)** — Admin-only ledger for money held in trust: holders, deposits/withdrawals, stored balances backed by append-only transactions, and an opening-deposit option.
- **Users & Roles** — Admin-managed users with role-based access (admin/staff).
- **Profile & Auth** — Authentication and profile management powered by Laravel Breeze.

## Tech Stack

- **Backend:** PHP 8.3, Laravel 13
- **Frontend:** Blade, Tailwind CSS, Alpine.js, Vite
- **Charts:** Chart.js
- **Database:** MySQL
- **Testing:** PHPUnit

## Requirements

- PHP 8.3+
- Composer
- Node.js & npm
- MySQL

## Setup

1. **Clone the repository**
   ```bash
   git clone https://github.com/yasirZokri/pharmacy-clinic-management-system.git
   cd pharmacy-clinic-management-system
   ```

2. **Install dependencies and prepare the app**
   ```bash
   composer run setup
   ```
   This installs PHP/Node dependencies, creates `.env` (if missing), generates the app key, runs migrations, and builds frontend assets.

3. **Configure the database**

   Update the database values in `.env` to match your local MySQL setup:

   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=pharmacy
   DB_USERNAME=root
   DB_PASSWORD=your_password
   ```

   Then run migrations if needed:
   ```bash
   php artisan migrate
   ```

4. **Run the application**
   ```bash
   composer run dev
   ```
   Or run the services separately:
   ```bash
   php artisan serve
   npm run dev
   ```

## Testing

Run the test suite:

```bash
php artisan test --compact
```

The PHPUnit configuration uses a MySQL testing database (`pharmacy_testing`) as defined in `phpunit.xml`.

## Project Notes

- Money/ledger actions (sales, debts, Amanat) are handled through application actions/transactions to keep records consistent.
- Amanat transactions are append-only; corrections are recorded as opposite transactions.
- A sample database dump is included as `backup_pharmacy.sql`.

## License

This project is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
