<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Enums\PaymentRecordStatus;
use App\Enums\ScheduleStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\FlightSchedule;
use App\Models\Payment;
use App\Services\SeatInventory;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request, SeatInventory $inventory)
    {
        [$from, $to] = $this->range($request);

        $bookings = Booking::with('outbound.flight.destination')
            ->whereBetween('created_at', [$from, $to])
            ->get();

        $summary = [
            'total' => $bookings->count(),
            'confirmed' => $bookings->whereIn('status', [BookingStatus::Confirmed, BookingStatus::Completed])->count(),
            'cancelled' => $bookings->where('status', BookingStatus::Cancelled)->count(),
            'passengers' => $bookings->where('status', '!=', BookingStatus::Cancelled)->sum(fn ($b) => $b->passengerCount()),
            'revenue' => (float) Payment::where('status', PaymentRecordStatus::Verified)->whereBetween('reviewed_at', [$from, $to])->sum('amount'),
            'refunded' => (float) Payment::where('status', PaymentRecordStatus::Refunded)->whereBetween('updated_at', [$from, $to])->sum('amount'),
        ];
        $summary['cancellation_rate'] = $summary['total'] ? round($summary['cancelled'] / $summary['total'] * 100, 1) : 0;

        // Month buckets across the range, including empty months.
        $months = collect();
        for ($m = $from->copy()->startOfMonth(); $m->lte($to); $m->addMonth()) {
            $months[$m->format('Y-m')] = ['label' => $m->format('M Y'), 'bookings' => 0, 'cancelled' => 0, 'revenue' => 0.0];
        }
        foreach ($bookings as $b) {
            $key = $b->created_at->format('Y-m');
            if (isset($months[$key])) {
                $row = $months[$key];
                $row['bookings']++;
                $row['cancelled'] += $b->status === BookingStatus::Cancelled ? 1 : 0;
                $months[$key] = $row;
            }
        }
        Payment::where('status', PaymentRecordStatus::Verified)->whereBetween('reviewed_at', [$from, $to])
            ->get(['amount', 'reviewed_at'])
            ->each(function ($p) use ($months) {
                $key = $p->reviewed_at->format('Y-m');
                if (isset($months[$key])) {
                    $row = $months[$key];
                    $row['revenue'] += (float) $p->amount;
                    $months[$key] = $row;
                }
            });

        $destinations = $bookings->where('status', '!=', BookingStatus::Cancelled)
            ->groupBy(fn ($b) => $b->outbound->flight->destination->city)
            ->map(fn ($g, $city) => ['city' => $city, 'bookings' => $g->count(), 'passengers' => $g->sum(fn ($b) => $b->passengerCount())])
            ->sortByDesc('bookings')
            ->take(10)
            ->values();

        // Occupancy per route for departures in the range.
        $occupancy = FlightSchedule::with('flight.origin', 'flight.destination', 'flight.fares')
            ->whereBetween('departs_at', [$from, $to])
            ->where('status', '!=', ScheduleStatus::Cancelled)
            ->get()
            ->groupBy(fn ($s) => $s->flight->routeLabel())
            ->map(function ($schedules, $route) use ($inventory) {
                $capacity = 0;
                $booked = 0;
                foreach ($schedules as $s) {
                    $o = $inventory->occupancy($s);
                    $capacity += $o['capacity'];
                    $booked += $o['booked'];
                }

                return ['route' => $route, 'departures' => $schedules->count(), 'capacity' => $capacity, 'booked' => $booked,
                    'rate' => $capacity ? round($booked / $capacity * 100, 1) : 0];
            })
            ->sortByDesc('rate')
            ->values();

        $byStatus = collect(BookingStatus::cases())->mapWithKeys(fn ($s) => [$s->label() => $bookings->where('status', $s)->count()]);

        return view('admin.reports.index', compact('from', 'to', 'summary', 'months', 'destinations', 'occupancy', 'byStatus'));
    }

    public function export(Request $request): StreamedResponse
    {
        [$from, $to] = $this->range($request);

        $filename = "bookings_{$from->format('Ymd')}_{$to->format('Ymd')}.csv";

        return response()->streamDownload(function () use ($from, $to) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Reference', 'Booked on', 'Customer', 'Email', 'Route', 'Departure', 'Trip', 'Class', 'Passengers', 'Total', 'Status', 'Payment']);

            Booking::with('user', 'outbound.flight.origin', 'outbound.flight.destination')
                ->whereBetween('created_at', [$from, $to])
                ->orderBy('created_at')
                ->chunk(200, function ($chunk) use ($out) {
                    foreach ($chunk as $b) {
                        fputcsv($out, [
                            $b->reference,
                            $b->created_at->format('Y-m-d H:i'),
                            $b->user->name,
                            $b->contact_email,
                            $b->outbound->flight->routeLabel(),
                            $b->outbound->departs_at->format('Y-m-d H:i'),
                            $b->trip_type->label(),
                            $b->travel_class->label(),
                            $b->passengerCount(),
                            number_format((float) $b->total_amount, 2, '.', ''),
                            $b->status->label(),
                            $b->payment_status->label(),
                        ]);
                    }
                });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    /** @return array{0: Carbon, 1: Carbon} */
    private function range(Request $request): array
    {
        $from = rescue(fn () => Carbon::createFromFormat('Y-m-d', (string) $request->query('from'))->startOfDay(), now()->subMonths(5)->startOfMonth(), false);
        $to = rescue(fn () => Carbon::createFromFormat('Y-m-d', (string) $request->query('to'))->endOfDay(), now()->endOfDay(), false);

        if ($from->gt($to)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }

        return [$from, $to];
    }
}
