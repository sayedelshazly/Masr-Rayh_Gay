<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class BookingController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->only(['status', 'search']);

        $bookings = Booking::with(['tour:id,slug,title_ar,title_en', 'departure:id,date,time'])
            ->when($filters['status'] ?? null, function ($query, $status) {
                if (in_array($status, Booking::STATUSES, true)) {
                    $query->where('status', $status);
                }
            })
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->whereLike('reference', "%{$search}%")
                        ->orWhereLike('customer_email', "%{$search}%")
                        ->orWhereLike('customer_name', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Booking $booking) => array_merge($booking->toArray(), [
                'whatsapp_url' => $booking->whatsappUrl(),
            ]));

        return Inertia::render('Admin/Bookings/Index', [
            'bookings' => $bookings,
            'statuses' => Booking::STATUSES,
            'filters' => [
                'status' => $filters['status'] ?? '',
                'search' => $filters['search'] ?? '',
            ],
        ]);
    }

    public function show(Booking $booking): Response
    {
        $booking->load(['tour.destination', 'user:id,name,email', 'departure']);

        return Inertia::render('Admin/Bookings/Show', [
            'booking' => $booking,
            'statuses' => Booking::STATUSES,
            'whatsappUrl' => $booking->whatsappUrl(),
            'whatsappTemplates' => $booking->whatsappTemplates(),
        ]);
    }

    public function updateStatus(Request $request, Booking $booking): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(Booking::STATUSES)],
        ]);

        $newStatus = $validated['status'];

        \Illuminate\Support\Facades\DB::transaction(function () use ($booking, $newStatus) {
            $live = in_array($newStatus, [Booking::STATUS_PENDING, Booking::STATUS_CONFIRMED], true);

            if ($live && $booking->departure_id) {
                // Lock the departure so two admins (or an admin and a guest)
                // can never both take the last seats.
                $departure = \App\Models\TourDeparture::whereKey($booking->departure_id)->lockForUpdate()->first();
                $party = $booking->adults + $booking->children;

                if ($departure && $party > $departure->seatsRemaining($booking->id)) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'status' => 'Not enough seats left on this departure for this booking (المقاعد المتبقية لا تكفي).',
                    ]);
                }
            }

            $booking->update(['status' => $newStatus]);
        });

        return back();
    }
}
