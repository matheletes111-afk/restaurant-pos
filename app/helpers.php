<?php

use App\Models\RestaurantMaster;

if (!function_exists('clear_restaurant_currency_cache')) {
    function clear_restaurant_currency_cache(?int $restaurantId = null): void
    {
        $GLOBALS['__bb_rest_currency_cache'] = $GLOBALS['__bb_rest_currency_cache'] ?? [];
        if ($restaurantId === null) {
            $GLOBALS['__bb_rest_currency_cache'] = [];
        } else {
            unset($GLOBALS['__bb_rest_currency_cache'][$restaurantId]);
        }
    }
}

if (!function_exists('resolve_restaurant_currency')) {
    /**
     * Resolve currency code & symbol for a restaurant (defaults to INR / ₹).
     *
     * @param  RestaurantMaster|int|null  $restaurant
     * @return array{code: string, symbol: string}
     */
    function resolve_restaurant_currency($restaurant = null): array
    {
        if ($restaurant instanceof RestaurantMaster) {
            $symbol = trim((string) ($restaurant->currency_symbol ?? ''));
            $code = trim((string) ($restaurant->currency_code ?? ''));
            if ($symbol !== '' && $code !== '') {
                return ['code' => $code, 'symbol' => $symbol];
            }
            $restaurantId = (int) $restaurant->id;
        } elseif (is_numeric($restaurant) && (int) $restaurant > 0) {
            $restaurantId = (int) $restaurant;
        } else {
            $user = auth()->user();
            $restaurantId = $user && !empty($user->restaurant_id) ? (int) $user->restaurant_id : 0;
        }

        if ($restaurantId <= 0) {
            return ['code' => 'INR', 'symbol' => '₹'];
        }

        $GLOBALS['__bb_rest_currency_cache'] = $GLOBALS['__bb_rest_currency_cache'] ?? [];
        if (isset($GLOBALS['__bb_rest_currency_cache'][$restaurantId])) {
            return $GLOBALS['__bb_rest_currency_cache'][$restaurantId];
        }

        try {
            $row = RestaurantMaster::query()
                ->select(['id', 'currency_code', 'currency_symbol'])
                ->find($restaurantId);

            $symbol = $row && trim((string) $row->currency_symbol) !== '' ? trim((string) $row->currency_symbol) : '₹';
            $code = $row && trim((string) $row->currency_code) !== '' ? trim((string) $row->currency_code) : 'INR';
            $resolved = ['code' => $code, 'symbol' => $symbol];
        } catch (\Throwable $e) {
            $resolved = ['code' => 'INR', 'symbol' => '₹'];
        }

        $GLOBALS['__bb_rest_currency_cache'][$restaurantId] = $resolved;
        return $resolved;
    }
}

if (!function_exists('restaurant_currency_symbol')) {
    function restaurant_currency_symbol($restaurant = null): string
    {
        return resolve_restaurant_currency($restaurant)['symbol'];
    }
}

if (!function_exists('restaurant_currency_code')) {
    function restaurant_currency_code($restaurant = null): string
    {
        return resolve_restaurant_currency($restaurant)['code'];
    }
}
