<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Currency;
use App\Models\RestaurantMaster;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class RestaurantProfileController extends Controller
{
    /**
     * Show restaurant profile
     */
    public function showProfile(Request $request)
    {
        $user = Auth::user();
        $targetRestId = $user->restaurant_id;

        if ($request->has('outlet_id')) {
            $requestedId = (int) $request->get('outlet_id');
            $mainRest = $user->getMainRestaurant();
            if ($mainRest && ($mainRest->id === $requestedId || RestaurantMaster::where('parent_id', $mainRest->id)->where('id', $requestedId)->exists())) {
                $targetRestId = $requestedId;
                $user->restaurant_id = $targetRestId;
                $user->save();
                session(['active_restaurant_id' => $targetRestId]);
            }
        }

        $restaurant = RestaurantMaster::with('owner')
            ->where('id', $targetRestId)
            ->firstOrFail();

        $currencies = Currency::where('is_active', true)
            ->orderByRaw("CASE WHEN code = 'INR' THEN 0 ELSE 1 END, name ASC")
            ->get();

        return view('restaurant.profile', compact('restaurant', 'currencies'));
    }
    
    /**
     * Update restaurant profile
     */
    public function updateProfile(Request $request)
    {
        // Validation
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'restaurant_name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'address' => 'required|string',
            'pincode' => 'required|string|max:10',
            'gstin' => 'nullable|string|max:50',
            'vatin' => 'nullable|string|max:50',
            'thermal_print_size' => 'nullable|string|in:80mm,58mm',
            'fssai_number' => 'nullable|string|max:50',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'geofence_radius_meters' => 'nullable|integer|min:10|max:1000',
            'geofence_enabled' => 'nullable',
            'gst_percentage' => 'nullable|numeric|min:0|max:100',
            'vat_percentage' => 'nullable|numeric|min:0|max:100',
            'currency_id' => 'nullable|integer|exists:currencies,id',
            'upi_id' => 'nullable|string|max:100',
            'qr_code_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,webp,svg,gif|max:3072'
        ]);
        
        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }
        
        try {
            DB::beginTransaction();
            
            $targetRestId = auth()->user()->restaurant_id;
            if ($request->has('outlet_id')) {
                $requestedId = (int) $request->get('outlet_id');
                $mainRest = Auth::user()->getMainRestaurant();
                if ($mainRest && ($mainRest->id === $requestedId || RestaurantMaster::where('parent_id', $mainRest->id)->where('id', $requestedId)->exists())) {
                    $targetRestId = $requestedId;
                }
            }

            // Get restaurant
            $restaurant = RestaurantMaster::where('id', $targetRestId)->firstOrFail();
            
            // Get user (owner)
            $user = User::find($restaurant->owner_id) ?: Auth::user();
            
            // Update User Table (Phone only - email is readonly)
            // Update User Table (Name and Phone - email is readonly)
            if ($user) {
                if ($request->filled('name')) {
                    $user->name = trim($request->name);
                }
                $user->phone = $request->phone;
                $user->save();
            }

            // Keep currently authenticated user name in sync if different user instance
            if (Auth::check() && $user && Auth::id() !== $user->id && $request->filled('name')) {
                Auth::user()->update(['name' => trim($request->name)]);
            }

            // Ensure directory exists
            $targetDir = storage_path('app/public/restaurant');
            if (!file_exists($targetDir)) {
                mkdir($targetDir, 0755, true);
            }
            
            // Handle Logo image upload
            if ($request->hasFile('logo')) {
                $logoImage = $request->file('logo');
                $logoFilename = 'logo_' . time() . '_' . rand(1000, 9999) . '.' . $logoImage->getClientOriginalExtension();
                
                if ($restaurant->logo && file_exists($targetDir . '/' . $restaurant->logo)) {
                    @unlink($targetDir . '/' . $restaurant->logo);
                }
                $logoImage->move($targetDir, $logoFilename);
                $restaurant->logo = $logoFilename;
            }

            // Handle QR Code image upload
            if ($request->hasFile('qr_code_image')) {
                $image = $request->file('qr_code_image');
                $filename = 'qr_' . time() . '_' . rand(1000, 9999) . '.' . $image->getClientOriginalExtension();

                if ($restaurant->qr_code_image && file_exists($targetDir . '/' . $restaurant->qr_code_image)) {
                    @unlink($targetDir . '/' . $restaurant->qr_code_image);
                }
                $image->move($targetDir, $filename);
                $restaurant->qr_code_image = $filename;
            }

            // Update Restaurant Master
            $restaurant->name = $request->restaurant_name;
            $restaurant->address = $request->address;
            $restaurant->pincode = $request->pincode;
            $restaurant->gstin = $request->gstin;
            $restaurant->show_gstin_on_bill = $request->has('show_gstin_on_bill') ? $request->boolean('show_gstin_on_bill') : true;
            $restaurant->vatin = $request->vatin ? trim($request->vatin) : null;
            $restaurant->thermal_print_size = $request->thermal_print_size ?: '80mm';
            $restaurant->fssai_number = $request->fssai_number;
            $restaurant->gst_percentage = $request->gst_percentage ?? 0;
            $restaurant->vat_percentage = $request->vat_percentage ?? 0;
            $restaurant->round_off_enabled = $request->boolean('round_off_enabled');

            if ($request->filled('currency_id')) {
                $selectedCurrency = Currency::find($request->currency_id);
                if ($selectedCurrency) {
                    $restaurant->currency_id = $selectedCurrency->id;
                    $restaurant->currency_code = $selectedCurrency->code;
                    $restaurant->currency_symbol = $selectedCurrency->symbol;
                }
            } elseif (empty($restaurant->currency_code) || empty($restaurant->currency_symbol)) {
                $inr = Currency::where('code', 'INR')->first();
                $restaurant->currency_id = $inr ? $inr->id : null;
                $restaurant->currency_code = 'INR';
                $restaurant->currency_symbol = '₹';
            }

            $restaurant->upi_id = $request->upi_id;

            // Location & Geofence
            if ($request->filled('latitude') && $request->filled('longitude')) {
                $restaurant->latitude = $request->latitude;
                $restaurant->longitude = $request->longitude;
            } elseif ($request->has('clear_location') || ($request->has('latitude') && empty($request->latitude))) {
                $restaurant->latitude = null;
                $restaurant->longitude = null;
            }
            if ($request->filled('geofence_radius_meters')) {
                $restaurant->geofence_radius_meters = (int) $request->geofence_radius_meters;
            }
            $restaurant->geofence_enabled = $request->has('geofence_enabled') ? true : false;

            $restaurant->save();
            
            DB::commit();
            
            return redirect()->back()->with('success', 'Profile updated successfully');
            
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Error: ' . $e->getMessage());
        }
    }
    
    /**
     * Update password
     */
    public function updatePassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'current_password' => 'required',
            'new_password' => 'required|min:6',
        ]);
        
        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }
        
        try {
            $user = User::find(auth()->id());
            
            if (!Hash::check($request->current_password, $user->password)) {
                return redirect()->back()->with('error', 'Current password is incorrect');
            }
            
            $user->password = Hash::make($request->new_password);
            $user->save();
            
            return redirect()->back()->with('success', 'Password updated successfully');
            
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Error: ' . $e->getMessage());
        }
    }
}