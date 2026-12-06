<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\Auth\AdminLoginController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\BookingFlowController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\FlightSearchController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public website
|--------------------------------------------------------------------------
*/

Route::get('/', HomeController::class)->name('home');
Route::view('/about', 'pages.about')->name('about');
Route::get('/contact', [ContactController::class, 'create'])->name('contact');
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:5,1')->name('contact.store');

Route::get('/flights', [FlightSearchController::class, 'index'])->name('flights.search');

Route::prefix('appointments')->name('appointments.')->group(function () {
    Route::get('/schedule', [AppointmentController::class, 'create'])->name('create');
    Route::get('/slots', [AppointmentController::class, 'slots'])->name('slots');
    Route::post('/', [AppointmentController::class, 'store'])->middleware('throttle:10,1')->name('store');
    Route::get('/manage', [AppointmentController::class, 'lookupForm'])->name('lookup');
    Route::post('/manage', [AppointmentController::class, 'lookup'])->middleware('throttle:10,1')->name('lookup.submit');
    Route::get('/{appointment}', [AppointmentController::class, 'show'])->name('show');
    Route::post('/{appointment}/cancel', [AppointmentController::class, 'cancel'])->name('cancel');
});

/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:10,1');
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:10,1');

    Route::get('/forgot-password', [PasswordResetController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'store'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->name('password.update');

    Route::get('/admin/login', [AdminLoginController::class, 'create'])->name('admin.login');
    Route::post('/admin/login', [AdminLoginController::class, 'store'])->middleware('throttle:10,1');
});

Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

/*
|--------------------------------------------------------------------------
| Customer area
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {
    Route::prefix('booking')->name('booking.')->group(function () {
        Route::get('/passengers', [BookingFlowController::class, 'passengers'])->name('passengers');
        Route::post('/passengers', [BookingFlowController::class, 'savePassengers'])->name('passengers.save');
        Route::get('/review', [BookingFlowController::class, 'review'])->name('review');
        Route::post('/confirm', [BookingFlowController::class, 'store'])->name('store');
    });

    Route::prefix('my-bookings')->name('bookings.')->group(function () {
        Route::get('/', [BookingController::class, 'index'])->name('index');
        Route::get('/{booking}', [BookingController::class, 'show'])->name('show');
        Route::post('/{booking}/cancel', [BookingController::class, 'cancel'])->name('cancel');
        Route::post('/{booking}/payment', [BookingController::class, 'payment'])->name('payment');
    });

    Route::get('/account', [AccountController::class, 'index'])->name('account');
    Route::get('/account/profile', [AccountController::class, 'edit'])->name('account.profile');
    Route::put('/account/profile', [AccountController::class, 'update'])->name('account.profile.update');
    Route::put('/account/password', [AccountController::class, 'password'])->name('account.password');
});

/*
|--------------------------------------------------------------------------
| Admin dashboard
|--------------------------------------------------------------------------
*/

Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');

    Route::resource('flights', Admin\FlightController::class);
    Route::patch('flights/{flight}/toggle', [Admin\FlightController::class, 'toggle'])->name('flights.toggle');

    Route::get('schedules/calendar', [Admin\ScheduleController::class, 'calendar'])->name('schedules.calendar');
    Route::post('schedules/{schedule}/cancel', [Admin\ScheduleController::class, 'cancel'])->name('schedules.cancel');
    Route::resource('schedules', Admin\ScheduleController::class)->except('show');

    Route::get('bookings', [Admin\BookingController::class, 'index'])->name('bookings.index');
    Route::get('bookings/{booking}', [Admin\BookingController::class, 'show'])->name('bookings.show');
    Route::patch('bookings/{booking}/status', [Admin\BookingController::class, 'updateStatus'])->name('bookings.status');
    Route::post('bookings/{booking}/refund', [Admin\BookingController::class, 'refund'])->name('bookings.refund');

    Route::get('payments', [Admin\PaymentController::class, 'index'])->name('payments.index');
    Route::post('payments/{payment}/verify', [Admin\PaymentController::class, 'verify'])->name('payments.verify');
    Route::post('payments/{payment}/reject', [Admin\PaymentController::class, 'reject'])->name('payments.reject');

    Route::get('appointments/calendar', [Admin\AppointmentController::class, 'calendar'])->name('appointments.calendar');
    Route::get('appointments', [Admin\AppointmentController::class, 'index'])->name('appointments.index');
    Route::get('appointments/{appointment}', [Admin\AppointmentController::class, 'show'])->name('appointments.show');
    Route::patch('appointments/{appointment}/status', [Admin\AppointmentController::class, 'updateStatus'])->name('appointments.status');
    Route::patch('appointments/{appointment}/reschedule', [Admin\AppointmentController::class, 'reschedule'])->name('appointments.reschedule');

    Route::get('appointment-slots', [Admin\AppointmentSlotController::class, 'index'])->name('slots.index');
    Route::post('appointment-slots', [Admin\AppointmentSlotController::class, 'store'])->name('slots.store');
    Route::patch('appointment-slots/{slot}/toggle', [Admin\AppointmentSlotController::class, 'toggle'])->name('slots.toggle');
    Route::delete('appointment-slots/{slot}', [Admin\AppointmentSlotController::class, 'destroy'])->name('slots.destroy');

    Route::get('customers', [Admin\CustomerController::class, 'index'])->name('customers.index');
    Route::get('customers/{customer}', [Admin\CustomerController::class, 'show'])->name('customers.show');
    Route::put('customers/{customer}', [Admin\CustomerController::class, 'update'])->name('customers.update');
    Route::patch('customers/{customer}/toggle', [Admin\CustomerController::class, 'toggle'])->name('customers.toggle');

    Route::resource('airlines', Admin\AirlineController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('airports', Admin\AirportController::class)->except('show');

    Route::get('messages', [Admin\MessageController::class, 'index'])->name('messages.index');
    Route::patch('messages/{message}', [Admin\MessageController::class, 'update'])->name('messages.update');
    Route::delete('messages/{message}', [Admin\MessageController::class, 'destroy'])->name('messages.destroy');

    Route::get('reports', [Admin\ReportController::class, 'index'])->name('reports.index');
    Route::get('reports/export', [Admin\ReportController::class, 'export'])->name('reports.export');

    Route::get('account', [Admin\AccountController::class, 'edit'])->name('account');
    Route::put('account', [Admin\AccountController::class, 'update'])->name('account.update');
    Route::put('account/password', [Admin\AccountController::class, 'password'])->name('account.password');
});

/*
|--------------------------------------------------------------------------
| Legacy URLs from the previous version, kept so old links keep working
|--------------------------------------------------------------------------
*/

Route::redirect('/index', '/')->name('index');
Route::redirect('/feedback', '/contact')->name('feedback');
Route::redirect('/resetPassword', '/forgot-password')->name('resetPassword');
Route::redirect('/user/index', '/account')->name('user/index');
Route::redirect('/user/my_flight', '/my-bookings')->name('user/my_flight');
Route::redirect('/user/tickets', '/my-bookings')->name('user/tickets');
Route::redirect('/user/feedback', '/contact')->name('user/feedback');
Route::redirect('/user/about', '/about')->name('user/about');
Route::redirect('/admin/index', '/admin')->name('admin/index');
Route::redirect('/admin/list_flights', '/admin/flights')->name('admin/list_flights');
Route::redirect('/admin/add_flight', '/admin/flights/create')->name('admin/add_flight');
