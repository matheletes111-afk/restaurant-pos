<?php

namespace App\Http\Controllers;

use App\Models\RestaurantMaster;
use App\Models\TableManage;
use App\Models\TableReservation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RestaurantReservationController extends Controller
{
    private function resolveRestaurantId(): int
    {
        $user = Auth::user();
        if (!$user || empty($user->restaurant_id)) {
            abort(403, 'Restaurant context not found.');
        }

        return (int) $user->restaurant_id;
    }

    private function findOwnedReservation(int $id, int $restaurantId): TableReservation
    {
        return TableReservation::where('id', $id)
            ->where('restaurant_id', $restaurantId)
            ->firstOrFail();
    }

    public function index(Request $request)
    {
        $restaurantId = $this->resolveRestaurantId();
        $restaurant = RestaurantMaster::findOrFail($restaurantId);

        $statusFilter = trim((string) $request->input('status', ''));
        $search = trim((string) $request->input('search', ''));

        $query = TableReservation::where('restaurant_id', $restaurantId)
            ->with('table')
            ->orderByDesc('id');

        if (in_array($statusFilter, ['Pending', 'Accepted', 'Rejected', 'Allotted'], true)) {
            $query->where('status', $statusFilter);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('customer_name', 'like', "%{$search}%")
                  ->orWhere('customer_phone', 'like', "%{$search}%")
                  ->orWhere('reservation_code', 'like', "%{$search}%");
            });
        }

        $reservations = $query->paginate(15)->withQueryString();

        $counts = [
            'all' => TableReservation::where('restaurant_id', $restaurantId)->count(),
            'Pending' => TableReservation::where('restaurant_id', $restaurantId)->where('status', 'Pending')->count(),
            'Accepted' => TableReservation::where('restaurant_id', $restaurantId)->where('status', 'Accepted')->count(),
            'Allotted' => TableReservation::where('restaurant_id', $restaurantId)->where('status', 'Allotted')->count(),
            'Rejected' => TableReservation::where('restaurant_id', $restaurantId)->where('status', 'Rejected')->count(),
        ];

        $publicUrl = $restaurant->restaurant_id_unique
            ? route('public.reservation.form', $restaurant->restaurant_id_unique)
            : null;

        return view('restaurant.reservations.index', compact(
            'restaurant',
            'reservations',
            'statusFilter',
            'search',
            'counts',
            'publicUrl'
        ));
    }

    public function show(int $id)
    {
        $restaurantId = $this->resolveRestaurantId();
        $restaurant = RestaurantMaster::findOrFail($restaurantId);
        $reservation = $this->findOwnedReservation($id, $restaurantId);

        $tables = TableManage::where('restaurant_id', $restaurantId)
            ->where('status', 'A')
            ->with('category')
            ->orderBy('name')
            ->get();

        return view('restaurant.reservations.show', compact('restaurant', 'reservation', 'tables'));
    }

    public function update(Request $request, int $id)
    {
        $restaurantId = $this->resolveRestaurantId();
        $reservation = $this->findOwnedReservation($id, $restaurantId);

        $actionType = $request->input('action_type', 'save');

        $rules = [
            'customer_name' => 'required|string|max:255',
            'customer_phone' => 'required|string|max:30',
            'reservation_date' => 'required|date',
            'preferred_time' => 'required|string|max:10',
            'guest_count' => 'required|integer|min:1|max:200',
            'special_message' => 'nullable|string|max:1000',
            'restaurant_remarks' => 'nullable|string|max:1000',
            'table_id' => $actionType === 'accept' ? 'required|integer' : 'nullable|integer',
        ];

        $validated = $request->validate($rules, [
            'table_id.required' => 'Please select a table before accepting the reservation.',
        ]);

        $tableId = $reservation->table_id;
        if ($actionType === 'accept') {
            $table = TableManage::where('id', (int) $validated['table_id'])
                ->where('restaurant_id', $restaurantId)
                ->first();
            if (!$table) {
                return redirect()->back()->withInput()->withErrors(['table_id' => 'Selected table does not belong to this restaurant.']);
            }
            $tableId = $table->id;
        } elseif ($actionType === 'reject') {
            $tableId = null;
        } elseif (!empty($validated['table_id'])) {
            $table = TableManage::where('id', (int) $validated['table_id'])
                ->where('restaurant_id', $restaurantId)
                ->first();
            if ($table) {
                $tableId = $table->id;
            }
        }

        $newStatus = $reservation->status;
        if ($actionType === 'accept') {
            $newStatus = 'Accepted';
        } elseif ($actionType === 'reject') {
            $newStatus = 'Rejected';
        }

        $reservation->update([
            'customer_name' => trim($validated['customer_name']),
            'customer_phone' => trim($validated['customer_phone']),
            'reservation_date' => $validated['reservation_date'],
            'preferred_time' => $validated['preferred_time'],
            'guest_count' => (int) $validated['guest_count'],
            'special_message' => isset($validated['special_message']) ? trim($validated['special_message']) : null,
            'restaurant_remarks' => isset($validated['restaurant_remarks']) ? trim($validated['restaurant_remarks']) : null,
            'table_id' => $tableId,
            'status' => $newStatus,
            'updated_by' => Auth::id(),
        ]);

        $msg = match ($actionType) {
            'accept' => 'Reservation accepted and table assigned.',
            'reject' => 'Reservation rejected.',
            default => 'Reservation details updated.',
        };

        return redirect()
            ->route('restaurant.reservations.show', $reservation->id)
            ->with('success', $msg);
    }

    public function allot(int $id)
    {
        $restaurantId = $this->resolveRestaurantId();
        $reservation = $this->findOwnedReservation($id, $restaurantId);

        if ($reservation->status !== 'Accepted' || empty($reservation->table_id)) {
            return redirect()
                ->route('restaurant.reservations.show', $reservation->id)
                ->withErrors(['allot' => 'Only Accepted reservations with an assigned table can be allotted.']);
        }

        $reservation->update([
            'status' => 'Allotted',
            'allotted_at' => now(),
            'updated_by' => Auth::id(),
        ]);

        return redirect()->route('order.create', [
            'table_id' => $reservation->table_id,
            'reservation_id' => $reservation->id,
        ]);
    }

    public function destroy(int $id)
    {
        $restaurantId = $this->resolveRestaurantId();
        $reservation = $this->findOwnedReservation($id, $restaurantId);
        $reservation->delete();

        return redirect()
            ->route('restaurant.reservations.index')
            ->with('success', 'Reservation deleted successfully.');
    }
}
