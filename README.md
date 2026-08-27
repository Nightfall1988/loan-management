# Loan Management

A Laravel 12 application for managing loans and generating persisted amortization schedules. The application uses Livewire 4, Volt, Flux UI, Tailwind CSS 4, and PostgreSQL.

## Setup with Docker

Requirements: Docker Desktop with Compose.

```bash
git clone <repository-url>
cd loan-management
docker compose up --build
```

Open <http://localhost:8000>. Register a new account, or log in with one of the test accounts already seeded into the database:

| Email | Password | Notes |
|---|---|---|
| `test@example.com` | `password` | Seeded by `TestDataSeeder`; comes with 2 sample loans and their complete payment schedules. |
| `admin@test.com` | `Password123!` | Created every time the container starts, via `php artisan user:create`. |

Both accounts are (re)created automatically by [docker/entrypoint.sh](docker/entrypoint.sh) on every `docker compose up`, so they're always available without any manual setup steps. Then open **Loans** from the sidebar.

To create a login user directly from the command line:

```bash
docker compose exec app php artisan user:create user@example.com 'secret-password' --name="Demo User"
```

The command creates a new user or updates an existing user's name and password. The password is hashed before it is stored.

The container waits for PostgreSQL, runs migrations, and builds the frontend assets during the image build. The default development database is:

- Database: `loan_management`
- User: `loan_user`
- Password: `loan_password`

## Local Commands

With the containers running:

```bash
docker compose exec app php artisan test --compact
docker compose exec app vendor/bin/pint --dirty --format agent
docker compose exec app php artisan route:list
```

## Usage

1. Create a loan with its name, principal, annual interest rate, term in months, and loan start date. The first scheduled payment is one month after the start date.
2. The application calculates the monthly payment and writes one payment row per month.
3. Open **View schedule** to inspect payment dates, principal, interest, total payment, and remaining balance.
4. Editing a loan regenerates its schedule. Deleting a loan also deletes its payments.

Each loan is owned by the authenticated user. Schedule reads and loan mutations are scoped to that owner.

## Seed Test Data

The default database seeder creates or updates `test@example.com` with the password `password`, plus two loans and their complete payment schedules. This already runs automatically every time the container starts (see [docker/entrypoint.sh](docker/entrypoint.sh)), so you don't need to run it by hand - but it's safe to re-run manually if you want to reset the seeded data back to its original state:

```bash
docker compose exec app php artisan db:seed
```

`TestDataSeeder` is repeatable: running it again refreshes the seeded schedules instead of creating duplicate loans.

## Amortization

For an interest-bearing loan, the monthly payment is calculated with:

`M = P * (r * (1 + r)^n) / ((1 + r)^n - 1)`

where `P` is the principal, `r` is the annual interest rate divided by 100 and 12, and `n` is the number of monthly payments. Zero-interest loans use principal divided by the term. Monetary values are rounded to cents and the final payment closes any rounding remainder.

## Testing

The amortization service has unit coverage for standard interest-bearing schedules and zero-interest schedules. Feature coverage verifies schedule persistence, update regeneration, CRUD ownership, and schedule authorization.
