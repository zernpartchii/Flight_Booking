# Flight Booking

A Laravel 10 flight booking system with a customer website and an admin dashboard.

**Customers can:**
- search flights, one-way or round-trip
- book with passenger details
- submit payments for verification
- manage bookings
- request travel consultation appointments

**Admins can:**
- manage flights, schedules, bookings, payments, appointments, customers, airlines and airports
- review contact messages
- view and export reports

There is no front-end build step. The site uses Bootstrap 5, Bootstrap Icons, Chart.js and vanilla JavaScript from `public/assets`.

## Setup

Requirements: PHP 8.1+, Composer, MySQL.

```bash
composer install
cp .env.example .env        # set DB_* and, optionally, ADMIN_EMAIL / ADMIN_PASSWORD
php artisan key:generate
php artisan migrate --seed  # creates the admin account and the Philippine airport list
php artisan storage:link    # needed for airport image uploads
php artisan serve
```

If `ADMIN_PASSWORD` is empty, the seeder generates a random password and prints it once.

- Admin sign-in: `/admin/login`
- Customer sign-up: `/register`

### Demo data (optional)

```bash
php artisan db:seed --class=DemoDataSeeder
```

This adds three clearly fictional airlines, 24 routes, 60 days of departures and 3 weeks of appointment slots. It creates no bookings, payments or customers. Set `BOOKING_DEMO_NOTICE=true` to show a banner saying the data is fictional.

### Destination photos (optional)

```bash
php artisan db:seed --class=AirportImageSeeder
```

This downloads free Pexels photos for 11 of the airports and stores them in `storage/app/public/airports`. It needs internet access and `storage:link`. Airports that already have a photo are skipped.

Admins can also upload a photo, or paste an image link, under **Admin → Airports → Edit**.

## How payments work

No payment gateway is integrated, and the site never collects card details.

1. A booking is created as **Pending / Payment Pending**, and its seats are held.
2. The customer pays outside the site through GCash, bank transfer or over the counter. The instructions are set in `BOOKING_*_DETAILS`. The customer then submits the transaction reference, and the booking becomes **For Verification**.
3. An admin checks the payment under **Payments**:
   - **Verify:** the booking becomes Paid and Confirmed.
   - **Reject:** the booking goes back to Payment Pending with a reason, and the customer can submit again.

An admin cannot confirm a booking until its payment is verified. Refunds can only be recorded for bookings that were paid and then cancelled.

## Booking rules

These live in `config/booking.php` and can be overridden from `.env`.

- **Fares and charges:**
  - Children pay 75% of the adult fare and infants pay 10%. Infants don't take a seat.
  - 12% tax applies.
  - A service fee is charged per seated passenger per flight.
- **Booking cut-off:** booking closes 3 hours before departure.
- **Cancellation:** customers can cancel up to 24 hours before departure.
- **Seat availability:**
  - Availability is worked out from active bookings, and rows are locked while a booking is made, so a flight can't be overbooked.
  - Cancelling a booking or departure frees its seats.
- **Appointments:**
  - Appointment slots have a capacity and are locked the same way.
  - Rejected and cancelled appointments free their place.

## Tests

```bash
php artisan test
```

The tests run on in-memory SQLite (see `phpunit.xml`). They cover:
- search
- the full booking flow
- overbooking
- payments and status changes
- appointments
- admin access control
- every admin page
