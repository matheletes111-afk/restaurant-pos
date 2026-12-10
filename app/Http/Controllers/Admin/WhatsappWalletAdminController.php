<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RestaurantMaster;
use App\Models\WhatsappSetting;
use App\Models\WhatsappWallet;
use App\Models\WhatsappWalletTransaction;
use App\Services\WhatsappWalletService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

class WhatsappWalletAdminController extends Controller
{
    public function __construct(private WhatsappWalletService $walletService)
    {
    }

    private function ensureSuperAdmin(): void
    {
        if (!Auth::check() || Auth::user()->role !== 'SA') {
            abort(403, 'Unauthorized');
        }
    }

    public function index(Request $request)
    {
        $this->ensureSuperAdmin();

        $search = trim((string) $request->input('search', ''));
        $txType = $request->input('tx_type', '');
        $txRestaurantId = $request->input('tx_restaurant_id', '');

        $globalRate = WhatsappSetting::getGlobalRate();
        $setting = WhatsappSetting::with('updater')->orderBy('id')->first();

        $restaurantsQuery = RestaurantMaster::query()
            ->leftJoin('whatsapp_wallets', 'restaurant_master.id', '=', 'whatsapp_wallets.restaurant_id')
            ->leftJoin('users', 'restaurant_master.owner_id', '=', 'users.id')
            ->where(function ($q) {
                $q->whereNull('restaurant_master.status')
                  ->orWhere('restaurant_master.status', '!=', 'D');
            })
            ->select([
                'restaurant_master.id',
                'restaurant_master.name',
                'restaurant_master.restaurant_id_unique',
                'users.phone as owner_phone',
                'users.email as owner_email',
                'whatsapp_wallets.balance as wallet_balance',
                'whatsapp_wallets.total_credited as wallet_credited',
                'whatsapp_wallets.total_debited as wallet_debited',
                'whatsapp_wallets.updated_at as wallet_updated_at',
            ]);

        if ($search !== '') {
            $restaurantsQuery->where(function ($q) use ($search) {
                $q->where('restaurant_master.name', 'like', "%{$search}%")
                  ->orWhere('restaurant_master.restaurant_id_unique', 'like', "%{$search}%")
                  ->orWhere('users.phone', 'like', "%{$search}%")
                  ->orWhere('users.email', 'like', "%{$search}%");
            });
        }

        $restaurants = $restaurantsQuery
            ->orderByDesc('whatsapp_wallets.balance')
            ->orderBy('restaurant_master.name')
            ->paginate(15, ['*'], 'wallets_page')
            ->withQueryString();

        $totals = [
            'total_balance' => (float) WhatsappWallet::sum('balance'),
            'total_credited' => (float) WhatsappWallet::sum('total_credited'),
            'total_debited' => (float) WhatsappWallet::sum('total_debited'),
            'active_wallets' => (int) WhatsappWallet::where('balance', '>', 0)->count(),
        ];

        $txQuery = WhatsappWalletTransaction::with(['restaurant', 'creator'])->orderByDesc('id');
        if (in_array($txType, ['credit', 'debit'], true)) {
            $txQuery->where('type', $txType);
        }
        if (!empty($txRestaurantId)) {
            $txQuery->where('restaurant_id', (int) $txRestaurantId);
        }
        $transactions = $txQuery->paginate(15, ['*'], 'tx_page')->withQueryString();

        $allRestaurants = RestaurantMaster::where(function ($q) {
            $q->whereNull('status')->orWhere('status', '!=', 'D');
        })->orderBy('name')->get(['id', 'name', 'restaurant_id_unique']);

        return view('admin.whatsapp_wallet.index', compact(
            'globalRate',
            'setting',
            'restaurants',
            'totals',
            'transactions',
            'allRestaurants',
            'search',
            'txType',
            'txRestaurantId'
        ));
    }

    public function updateRate(Request $request)
    {
        $this->ensureSuperAdmin();

        $validated = $request->validate([
            'per_sms_rate' => 'required|numeric|min:0|max:999.9999',
        ]);

        WhatsappSetting::updateGlobalRate((float) $validated['per_sms_rate'], Auth::id());

        return redirect()
            ->route('admin.whatsapp.wallet.index')
            ->with('success', 'Global per-SMS rate updated to ₹' . number_format((float) $validated['per_sms_rate'], 4) . ' per message.');
    }

    public function adjustWallet(Request $request)
    {
        $this->ensureSuperAdmin();

        $validated = $request->validate([
            'restaurant_id' => 'required|integer|exists:restaurant_master,id',
            'action_type' => 'required|in:credit,debit',
            'amount' => 'required|numeric|min:0.01|max:1000000',
            'description' => 'nullable|string|max:255',
        ]);

        $restaurantId = (int) $validated['restaurant_id'];
        $amount = (float) $validated['amount'];
        $desc = trim((string) ($validated['description'] ?? ''));

        try {
            if ($validated['action_type'] === 'credit') {
                $this->walletService->credit(
                    $restaurantId,
                    $amount,
                    'admin_adjustment',
                    null,
                    $desc !== '' ? $desc : 'Admin wallet credit',
                    Auth::id()
                );
                $msg = 'Credited ₹' . number_format($amount, 2) . ' to restaurant WhatsApp wallet.';
            } else {
                $this->walletService->debit(
                    $restaurantId,
                    $amount,
                    'admin_adjustment',
                    null,
                    $desc !== '' ? $desc : 'Admin wallet debit',
                    Auth::id()
                );
                $msg = 'Debited ₹' . number_format($amount, 2) . ' from restaurant WhatsApp wallet.';
            }

            return redirect()->route('admin.whatsapp.wallet.index')->with('success', $msg);
        } catch (RuntimeException $e) {
            return redirect()->route('admin.whatsapp.wallet.index')->withErrors(['wallet' => $e->getMessage()]);
        }
    }
}
