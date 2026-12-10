<?php

namespace App\Http\Controllers;

use App\Models\RestaurantMaster;
use App\Models\WhatsappCampaign;
use App\Models\WhatsappCampaignUser;
use App\Services\WhatsappWalletService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use RuntimeException;

class WhatsappCampaignController extends Controller
{
    public function __construct(private WhatsappWalletService $walletService)
    {
    }

    private function resolveRestaurantId(): int
    {
        $user = Auth::user();
        if (!$user || empty($user->restaurant_id)) {
            abort(403, 'Restaurant context not found.');
        }

        return (int) $user->restaurant_id;
    }

    private function findOwnedCampaign(int $campaignId, int $restaurantId): WhatsappCampaign
    {
        return WhatsappCampaign::where('id', $campaignId)
            ->where('restaurant_id', $restaurantId)
            ->firstOrFail();
    }

    private function normalizePhone(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        } elseif (strlen($digits) === 12 && str_starts_with($digits, '91')) {
            $digits = substr($digits, 2);
        }

        return strlen($digits) >= 7 && strlen($digits) <= 15 ? $digits : '';
    }

    public function index()
    {
        $restaurantId = $this->resolveRestaurantId();
        $restaurant = RestaurantMaster::findOrFail($restaurantId);
        $wallet = $this->walletService->getOrCreateWallet($restaurantId);
        $globalRate = $this->walletService->getGlobalRate();
        $maxSendableMessages = $globalRate > 0 ? (int) floor((float) $wallet->balance / $globalRate) : null;

        $campaigns = WhatsappCampaign::where('restaurant_id', $restaurantId)
            ->with('transaction')
            ->withCount('users')
            ->orderByDesc('id')
            ->paginate(15);

        return view('restaurant.whatsapp_campaigns', compact(
            'restaurant',
            'wallet',
            'globalRate',
            'maxSendableMessages',
            'campaigns'
        ));
    }

    public function store(Request $request)
    {
        $restaurantId = $this->resolveRestaurantId();

        $validated = $request->validate([
            'campaign_name' => 'required|string|max:255',
            'message_count' => 'required|integer|min:1|max:1000000',
            'message_content' => 'nullable|string|max:2000',
        ]);

        $campaignName = trim($validated['campaign_name']);
        $messageCount = (int) $validated['message_count'];
        $messageContent = isset($validated['message_content']) ? trim($validated['message_content']) : null;
        $globalRate = $this->walletService->getGlobalRate();
        $totalCost = round($messageCount * $globalRate, 2);

        try {
            $campaign = DB::transaction(function () use ($restaurantId, $campaignName, $messageCount, $messageContent, $globalRate, $totalCost) {
                $tx = $this->walletService->debitForMessage(
                    $restaurantId,
                    $messageCount,
                    null,
                    "WhatsApp Campaign: {$campaignName} ({$messageCount} msgs)",
                    Auth::id(),
                    ['campaign_name' => $campaignName]
                );

                $campaign = WhatsappCampaign::create([
                    'restaurant_id' => $restaurantId,
                    'campaign_name' => $campaignName,
                    'message_content' => $messageContent,
                    'message_count' => $messageCount,
                    'rate_applied' => $globalRate,
                    'total_cost' => $totalCost,
                    'status' => 'created',
                    'wallet_transaction_id' => $tx->id,
                    'created_by' => Auth::id(),
                ]);

                $tx->reference_id = 'campaign_' . $campaign->id;
                $tx->save();

                return $campaign;
            });

            return redirect()
                ->route('restaurant.whatsapp.campaigns.index')
                ->with('success', "Campaign \"{$campaign->campaign_name}\" created! ₹" . number_format((float) $campaign->total_cost, 2) . " deducted from your WhatsApp wallet for {$campaign->message_count} messages.");
        } catch (RuntimeException $e) {
            $wallet = $this->walletService->getOrCreateWallet($restaurantId);
            $maxSendable = $globalRate > 0 ? (int) floor((float) $wallet->balance / $globalRate) : 0;

            return redirect()
                ->route('restaurant.whatsapp.campaigns.index')
                ->withInput()
                ->withErrors([
                    'wallet' => "Insufficient WhatsApp wallet balance (₹" . number_format((float) $wallet->balance, 2) . "). With your current balance, you can send up to {$maxSendable} messages, but {$messageCount} messages require ₹" . number_format($totalCost, 2) . ". Please recharge your wallet first.",
                ]);
        }
    }

    public function users(Request $request, int $campaignId)
    {
        $restaurantId = $this->resolveRestaurantId();
        $restaurant = RestaurantMaster::findOrFail($restaurantId);
        $campaign = $this->findOwnedCampaign($campaignId, $restaurantId);

        $search = trim((string) $request->input('search', ''));
        $usersQuery = WhatsappCampaignUser::where('campaign_id', $campaign->id)->orderByDesc('id');
        if ($search !== '') {
            $usersQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $users = $usersQuery->paginate(25)->withQueryString();
        $currentCount = WhatsappCampaignUser::where('campaign_id', $campaign->id)->count();
        $remainingSlots = max(0, (int) $campaign->message_count - $currentCount);

        return view('restaurant.whatsapp_campaign_users', compact(
            'restaurant',
            'campaign',
            'users',
            'currentCount',
            'remainingSlots',
            'search'
        ));
    }

    public function storeUser(Request $request, int $campaignId)
    {
        $restaurantId = $this->resolveRestaurantId();
        $campaign = $this->findOwnedCampaign($campaignId, $restaurantId);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:30',
        ]);

        $phone = $this->normalizePhone($validated['phone']);
        if ($phone === '') {
            return redirect()
                ->route('restaurant.whatsapp.campaigns.users', $campaign->id)
                ->withInput()
                ->withErrors(['phone' => 'Please enter a valid phone number (at least 7 digits).']);
        }

        $name = trim($validated['name']);

        try {
            DB::transaction(function () use ($campaign, $restaurantId, $name, $phone) {
                $lockedCampaign = WhatsappCampaign::where('id', $campaign->id)->lockForUpdate()->firstOrFail();
                $currentCount = WhatsappCampaignUser::where('campaign_id', $lockedCampaign->id)->count();

                if ($currentCount >= (int) $lockedCampaign->message_count) {
                    throw new RuntimeException("Campaign message limit ({$lockedCampaign->message_count}) reached. Cannot add more users.");
                }

                $exists = WhatsappCampaignUser::where('campaign_id', $lockedCampaign->id)
                    ->where('phone', $phone)
                    ->exists();
                if ($exists) {
                    throw new RuntimeException("Phone number {$phone} is already added to this campaign.");
                }

                WhatsappCampaignUser::create([
                    'campaign_id' => $lockedCampaign->id,
                    'restaurant_id' => $restaurantId,
                    'name' => $name,
                    'phone' => $phone,
                    'source' => 'manual',
                    'created_by' => Auth::id(),
                ]);
            });

            return redirect()
                ->route('restaurant.whatsapp.campaigns.users', $campaign->id)
                ->with('success', "User \"{$name}\" ({$phone}) added to campaign.");
        } catch (RuntimeException $e) {
            return redirect()
                ->route('restaurant.whatsapp.campaigns.users', $campaign->id)
                ->withInput()
                ->withErrors(['user' => $e->getMessage()]);
        }
    }

    public function updateUser(Request $request, int $campaignId, int $userId)
    {
        $restaurantId = $this->resolveRestaurantId();
        $campaign = $this->findOwnedCampaign($campaignId, $restaurantId);

        $campaignUser = WhatsappCampaignUser::where('id', $userId)
            ->where('campaign_id', $campaign->id)
            ->firstOrFail();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:30',
        ]);

        $phone = $this->normalizePhone($validated['phone']);
        if ($phone === '') {
            return redirect()
                ->route('restaurant.whatsapp.campaigns.users', $campaign->id)
                ->withErrors(['phone' => 'Please enter a valid phone number (at least 7 digits).']);
        }

        $duplicate = WhatsappCampaignUser::where('campaign_id', $campaign->id)
            ->where('phone', $phone)
            ->where('id', '!=', $campaignUser->id)
            ->exists();
        if ($duplicate) {
            return redirect()
                ->route('restaurant.whatsapp.campaigns.users', $campaign->id)
                ->withErrors(['phone' => "Phone number {$phone} already exists in this campaign."]);
        }

        $campaignUser->update([
            'name' => trim($validated['name']),
            'phone' => $phone,
        ]);

        return redirect()
            ->route('restaurant.whatsapp.campaigns.users', $campaign->id)
            ->with('success', 'Campaign user updated successfully.');
    }

    public function destroyUser(int $campaignId, int $userId)
    {
        $restaurantId = $this->resolveRestaurantId();
        $campaign = $this->findOwnedCampaign($campaignId, $restaurantId);

        $campaignUser = WhatsappCampaignUser::where('id', $userId)
            ->where('campaign_id', $campaign->id)
            ->firstOrFail();

        $campaignUser->delete();

        return redirect()
            ->route('restaurant.whatsapp.campaigns.users', $campaign->id)
            ->with('success', 'User removed from campaign.');
    }

    public function downloadSampleCsv()
    {
        $csv = "name,phone\nRahul Sharma,9876543210\nPriya Verma,9123456789\n";

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="whatsapp_campaign_users_sample.csv"',
        ]);
    }

    public function bulkUploadUsers(Request $request, int $campaignId)
    {
        $restaurantId = $this->resolveRestaurantId();
        $campaign = $this->findOwnedCampaign($campaignId, $restaurantId);

        $request->validate([
            'file' => 'required|file|max:5120',
        ]);

        $uploadedFile = $request->file('file');
        $ext = strtolower((string) $uploadedFile->getClientOriginalExtension());
        if (!in_array($ext, ['csv', 'txt', 'xlsx', 'xls'], true)) {
            return redirect()
                ->route('restaurant.whatsapp.campaigns.users', $campaign->id)
                ->withErrors(['file' => 'Unsupported file type. Please upload a .csv, .xlsx, or .xls file.']);
        }

        $realPath = $uploadedFile->getRealPath();
        try {
            $readerType = match ($ext) {
                'xlsx' => 'Xlsx',
                'xls' => 'Xls',
                default => 'Csv',
            };
            try {
                $reader = IOFactory::createReader($readerType);
                if ($readerType === 'Csv') {
                    $reader->setReadDataOnly(true);
                }
                $spreadsheet = $reader->load($realPath);
            } catch (\Throwable $inner) {
                $spreadsheet = IOFactory::load($realPath);
            }
            // Read raw values (formatData = false) so Excel numeric phone numbers don't become scientific notation
            $rows = $spreadsheet->getActiveSheet()->toArray(null, true, false, false);
        } catch (\Throwable $e) {
            return redirect()
                ->route('restaurant.whatsapp.campaigns.users', $campaign->id)
                ->withErrors(['file' => 'Unable to read uploaded file: ' . $e->getMessage()]);
        }

        $stats = DB::transaction(function () use ($campaign, $restaurantId, $rows) {
            $lockedCampaign = WhatsappCampaign::where('id', $campaign->id)->lockForUpdate()->firstOrFail();
            $currentCount = WhatsappCampaignUser::where('campaign_id', $lockedCampaign->id)->count();
            $limit = (int) $lockedCampaign->message_count;

            $existingPhones = WhatsappCampaignUser::where('campaign_id', $lockedCampaign->id)
                ->pluck('phone')
                ->flip()
                ->all();

            $added = 0;
            $skippedDuplicate = 0;
            $skippedLimit = 0;
            $skippedInvalid = 0;
            $nameCol = 0;
            $phoneCol = 1;
            $headerChecked = false;

            foreach ($rows as $row) {
                $cells = array_values((array) $row);
                $hasAny = false;
                foreach ($cells as $c) {
                    if (trim((string) $c) !== '') {
                        $hasAny = true;
                        break;
                    }
                }
                if (!$hasAny) {
                    continue;
                }

                // Detect header row on first non-empty row
                if (!$headerChecked) {
                    $headerChecked = true;
                    $foundName = null;
                    $foundPhone = null;
                    foreach ($cells as $colIdx => $cellVal) {
                        $label = strtolower(trim((string) $cellVal));
                        if ($foundName === null && str_contains($label, 'name')) {
                            $foundName = $colIdx;
                        }
                        if ($foundPhone === null && (str_contains($label, 'phone') || str_contains($label, 'mobile') || str_contains($label, 'whatsapp') || str_contains($label, 'number'))) {
                            $foundPhone = $colIdx;
                        }
                    }
                    if ($foundName !== null || $foundPhone !== null) {
                        if ($foundName !== null) {
                            $nameCol = $foundName;
                        }
                        if ($foundPhone !== null) {
                            $phoneCol = $foundPhone;
                        }
                        continue;
                    }
                }

                $rawName = trim((string) ($cells[$nameCol] ?? ''));
                $rawPhoneCell = $cells[$phoneCol] ?? '';
                if (is_int($rawPhoneCell) || is_float($rawPhoneCell) || (is_string($rawPhoneCell) && is_numeric(trim($rawPhoneCell)) && str_contains(strtolower($rawPhoneCell), 'e+'))) {
                    $rawPhone = sprintf('%.0f', (float) $rawPhoneCell);
                } else {
                    $rawPhone = trim((string) $rawPhoneCell);
                }

                $phone = $this->normalizePhone($rawPhone);
                if ($rawName === '' || $phone === '') {
                    $skippedInvalid++;
                    continue;
                }

                if (isset($existingPhones[$phone])) {
                    $skippedDuplicate++;
                    continue;
                }

                if (($currentCount + $added) >= $limit) {
                    $skippedLimit++;
                    continue;
                }

                WhatsappCampaignUser::create([
                    'campaign_id' => $lockedCampaign->id,
                    'restaurant_id' => $restaurantId,
                    'name' => mb_substr($rawName, 0, 255),
                    'phone' => $phone,
                    'source' => 'bulk_upload',
                    'created_by' => Auth::id(),
                ]);

                $existingPhones[$phone] = true;
                $added++;
            }

            return compact('added', 'skippedDuplicate', 'skippedLimit', 'skippedInvalid', 'limit');
        });

        $msg = "Bulk upload finished: {$stats['added']} added.";
        if ($stats['skippedDuplicate'] > 0) {
            $msg .= " {$stats['skippedDuplicate']} duplicate phone(s) skipped.";
        }
        if ($stats['skippedLimit'] > 0) {
            $msg .= " {$stats['skippedLimit']} skipped (campaign limit of {$stats['limit']} reached).";
        }
        if ($stats['skippedInvalid'] > 0) {
            $msg .= " {$stats['skippedInvalid']} invalid row(s) skipped.";
        }

        return redirect()
            ->route('restaurant.whatsapp.campaigns.users', $campaign->id)
            ->with('success', $msg);
    }

    public function importCustomersPage(Request $request, int $campaignId)
    {
        $restaurantId = $this->resolveRestaurantId();
        $restaurant = RestaurantMaster::findOrFail($restaurantId);
        $campaign = $this->findOwnedCampaign($campaignId, $restaurantId);

        $search = trim((string) $request->input('search', ''));

        $existingPhones = WhatsappCampaignUser::where('campaign_id', $campaign->id)
            ->pluck('phone')
            ->flip()
            ->all();

        $currentCount = count($existingPhones);
        $remainingSlots = max(0, (int) $campaign->message_count - $currentCount);

        $orders = DB::table('orders')
            ->where('restaurant_id', $restaurantId)
            ->whereNull('deleted_at')
            ->whereNotNull('customer_phone')
            ->where('customer_phone', '!=', '')
            ->orderByDesc('id')
            ->get(['customer_name', 'customer_phone', 'created_at']);

        $uniqueCustomers = [];
        foreach ($orders as $order) {
            $phone = $this->normalizePhone($order->customer_phone);
            if ($phone === '') {
                continue;
            }
            $name = trim((string) ($order->customer_name ?? ''));
            if ($name === '') {
                $name = 'Customer';
            }

            if (!isset($uniqueCustomers[$phone])) {
                $uniqueCustomers[$phone] = [
                    'name' => $name,
                    'phone' => $phone,
                    'already_added' => isset($existingPhones[$phone]),
                    'last_order_at' => $order->created_at,
                ];
            } elseif ($uniqueCustomers[$phone]['name'] === 'Customer' && $name !== 'Customer') {
                $uniqueCustomers[$phone]['name'] = $name;
            }
        }

        $customers = collect(array_values($uniqueCustomers));
        if ($search !== '') {
            $needle = mb_strtolower($search);
            $customers = $customers->filter(function ($c) use ($needle) {
                return str_contains(mb_strtolower($c['name']), $needle) || str_contains($c['phone'], $needle);
            })->values();
        }

        return view('restaurant.whatsapp_campaign_import_customers', compact(
            'restaurant',
            'campaign',
            'customers',
            'currentCount',
            'remainingSlots',
            'search'
        ));
    }

    public function importCustomersStore(Request $request, int $campaignId)
    {
        $restaurantId = $this->resolveRestaurantId();
        $campaign = $this->findOwnedCampaign($campaignId, $restaurantId);

        $validated = $request->validate([
            'customers' => 'required|array|min:1',
            'customers.*.name' => 'required|string|max:255',
            'customers.*.phone' => 'required|string|max:30',
        ]);

        $stats = DB::transaction(function () use ($campaign, $restaurantId, $validated) {
            $lockedCampaign = WhatsappCampaign::where('id', $campaign->id)->lockForUpdate()->firstOrFail();
            $currentCount = WhatsappCampaignUser::where('campaign_id', $lockedCampaign->id)->count();
            $limit = (int) $lockedCampaign->message_count;

            $existingPhones = WhatsappCampaignUser::where('campaign_id', $lockedCampaign->id)
                ->pluck('phone')
                ->flip()
                ->all();

            $added = 0;
            $skippedDuplicate = 0;
            $skippedLimit = 0;

            foreach ($validated['customers'] as $item) {
                $phone = $this->normalizePhone($item['phone'] ?? '');
                $name = trim((string) ($item['name'] ?? 'Customer'));
                if ($phone === '' || $name === '') {
                    continue;
                }

                if (isset($existingPhones[$phone])) {
                    $skippedDuplicate++;
                    continue;
                }

                if (($currentCount + $added) >= $limit) {
                    $skippedLimit++;
                    continue;
                }

                WhatsappCampaignUser::create([
                    'campaign_id' => $lockedCampaign->id,
                    'restaurant_id' => $restaurantId,
                    'name' => mb_substr($name, 0, 255),
                    'phone' => $phone,
                    'source' => 'existing_customer',
                    'created_by' => Auth::id(),
                ]);

                $existingPhones[$phone] = true;
                $added++;
            }

            return compact('added', 'skippedDuplicate', 'skippedLimit', 'limit');
        });

        $msg = "Imported {$stats['added']} customer(s) into campaign.";
        if ($stats['skippedDuplicate'] > 0) {
            $msg .= " {$stats['skippedDuplicate']} duplicate(s) skipped.";
        }
        if ($stats['skippedLimit'] > 0) {
            $msg .= " {$stats['skippedLimit']} skipped (limit of {$stats['limit']} reached).";
        }

        $redirectUrl = route('restaurant.whatsapp.campaigns.users', $campaign->id);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => $stats['added'] > 0 || $stats['skippedLimit'] === 0,
                'message' => $msg,
                'stats' => $stats,
                'redirect_url' => $redirectUrl,
            ]);
        }

        return redirect($redirectUrl)
            ->with($stats['added'] > 0 ? 'success' : 'warning', $msg);
    }
}
