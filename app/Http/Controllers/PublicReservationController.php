<?php

namespace App\Http\Controllers;

use App\Mail\NewTableReservationMail;
use App\Models\RestaurantMaster;
use App\Models\TableReservation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class PublicReservationController extends Controller
{
    private function findRestaurantByUniqueId(string $restaurantUniqueId): RestaurantMaster
    {
        return RestaurantMaster::where('restaurant_id_unique', $restaurantUniqueId)
            ->where(function ($q) {
                $q->whereNull('status')->orWhere('status', '!=', 'D');
            })
            ->firstOrFail();
    }

    public function show(string $restaurant_id_unique)
    {
        $restaurant = $this->findRestaurantByUniqueId($restaurant_id_unique);
        $owner = $restaurant->owner_id ? User::find($restaurant->owner_id) : null;
        $restaurantPhone = $owner->phone ?? null;

        return view('public.table_reservation', compact('restaurant', 'restaurantPhone'));
    }

    public function store(Request $request, string $restaurant_id_unique)
    {
        $restaurant = $this->findRestaurantByUniqueId($restaurant_id_unique);

        $validated = $request->validate([
            'customer_name' => 'required|string|max:255',
            'customer_phone' => 'required|string|max:30',
            'reservation_date' => 'required|date|after_or_equal:today',
            'preferred_time' => 'required|string|max:10',
            'guest_count' => 'required|integer|min:1|max:200',
            'special_message' => 'nullable|string|max:1000',
        ]);

        $reservation = TableReservation::create([
            'restaurant_id' => $restaurant->id,
            'customer_name' => trim($validated['customer_name']),
            'customer_phone' => trim($validated['customer_phone']),
            'reservation_date' => $validated['reservation_date'],
            'preferred_time' => $validated['preferred_time'],
            'guest_count' => (int) $validated['guest_count'],
            'special_message' => isset($validated['special_message']) ? trim($validated['special_message']) : null,
            'status' => 'Pending',
        ]);

        $reservation->reservation_code = 'RES-' . str_pad((string) $reservation->id, 4, '0', STR_PAD_LEFT);
        $reservation->save();

        $owner = $restaurant->owner_id ? User::find($restaurant->owner_id) : null;
        $recipientEmail = $restaurant->email ?: ($owner->email ?? null);
        if (!empty($recipientEmail)) {
            try {
                Mail::to($recipientEmail)->send(new NewTableReservationMail($reservation, $restaurant));
            } catch (\Throwable $e) {
                Log::warning('Failed to send table reservation email: ' . $e->getMessage());
            }
        }

        return redirect()
            ->route('public.reservation.form', $restaurant->restaurant_id_unique)
            ->with('reservation_success', [
                'code' => $reservation->reservation_code,
                'customer_name' => $reservation->customer_name,
                'date' => $reservation->reservation_date->format('d M Y'),
                'time' => $reservation->formatted_time,
                'guests' => $reservation->guest_count,
            ]);
    }
}
