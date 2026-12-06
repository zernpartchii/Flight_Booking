<?php

namespace App\Providers;

use App\Enums\AppointmentStatus;
use App\Enums\BookingStatus;
use App\Enums\PaymentRecordStatus;
use App\Models\Appointment;
use App\Models\Booking;
use App\Models\Feedback;
use App\Models\Payment;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // @money($amount) prints an amount in the configured currency.
        Blade::directive('money', fn ($expression) => "<?php echo e(\App\Support\Money::format({$expression})); ?>");

        // Counts for the admin notification bell and sidebar badges.
        View::composer('layouts.admin', function ($view) {
            $counts = [
                'bookings' => Booking::where('status', BookingStatus::Pending)->count(),
                'payments' => Payment::where('status', PaymentRecordStatus::Submitted)->count(),
                'appointments' => Appointment::where('status', AppointmentStatus::Pending)->count(),
                'messages' => Feedback::whereNull('read_at')->count(),
            ];
            $view->with('adminCounts', $counts)->with('adminAlertTotal', array_sum($counts));
        });
    }
}
