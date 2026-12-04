<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('currencies')) {
            Schema::create('currencies', function (Blueprint $table) {
                $table->id();
                $table->string('code', 10)->unique();
                $table->string('name', 100);
                $table->string('symbol', 16);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        $now = now();
        $currencies = [
            ['INR', 'Indian Rupee', '₹'],
            ['USD', 'US Dollar', '$'],
            ['EUR', 'Euro', '€'],
            ['GBP', 'British Pound', '£'],
            ['AED', 'UAE Dirham', 'د.إ'],
            ['SAR', 'Saudi Riyal', '﷼'],
            ['QAR', 'Qatari Riyal', 'ر.ق'],
            ['OMR', 'Omani Rial', 'ر.ع.'],
            ['KWD', 'Kuwaiti Dinar', 'د.ك'],
            ['BHD', 'Bahraini Dinar', '.د.ب'],
            ['SGD', 'Singapore Dollar', 'S$'],
            ['AUD', 'Australian Dollar', 'A$'],
            ['CAD', 'Canadian Dollar', 'C$'],
            ['NZD', 'New Zealand Dollar', 'NZ$'],
            ['JPY', 'Japanese Yen', '¥'],
            ['CNY', 'Chinese Yuan', '¥'],
            ['HKD', 'Hong Kong Dollar', 'HK$'],
            ['KRW', 'South Korean Won', '₩'],
            ['THB', 'Thai Baht', '฿'],
            ['MYR', 'Malaysian Ringgit', 'RM'],
            ['IDR', 'Indonesian Rupiah', 'Rp'],
            ['PHP', 'Philippine Peso', '₱'],
            ['VND', 'Vietnamese Dong', '₫'],
            ['BDT', 'Bangladeshi Taka', '৳'],
            ['PKR', 'Pakistani Rupee', '₨'],
            ['LKR', 'Sri Lankan Rupee', 'Rs'],
            ['NPR', 'Nepalese Rupee', 'रू'],
            ['BTN', 'Bhutanese Ngultrum', 'Nu.'],
            ['MVR', 'Maldivian Rufiyaa', 'Rf'],
            ['MMK', 'Myanmar Kyat', 'K'],
            ['KHR', 'Cambodian Riel', '៛'],
            ['LAK', 'Lao Kip', '₭'],
            ['TWD', 'Taiwan New Dollar', 'NT$'],
            ['CHF', 'Swiss Franc', 'CHF'],
            ['SEK', 'Swedish Krona', 'kr'],
            ['NOK', 'Norwegian Krone', 'kr'],
            ['DKK', 'Danish Krone', 'kr'],
            ['PLN', 'Polish Zloty', 'zł'],
            ['CZK', 'Czech Koruna', 'Kč'],
            ['HUF', 'Hungarian Forint', 'Ft'],
            ['RON', 'Romanian Leu', 'lei'],
            ['BGN', 'Bulgarian Lev', 'лв'],
            ['RUB', 'Russian Ruble', '₽'],
            ['UAH', 'Ukrainian Hryvnia', '₴'],
            ['TRY', 'Turkish Lira', '₺'],
            ['ILS', 'Israeli New Shekel', '₪'],
            ['EGP', 'Egyptian Pound', 'E£'],
            ['ZAR', 'South African Rand', 'R'],
            ['NGN', 'Nigerian Naira', '₦'],
            ['KES', 'Kenyan Shilling', 'KSh'],
            ['GHS', 'Ghanaian Cedi', '₵'],
            ['MAD', 'Moroccan Dirham', 'MAD'],
            ['TZS', 'Tanzanian Shilling', 'TSh'],
            ['UGX', 'Ugandan Shilling', 'USh'],
            ['ETB', 'Ethiopian Birr', 'Br'],
            ['BRL', 'Brazilian Real', 'R$'],
            ['MXN', 'Mexican Peso', 'Mex$'],
            ['ARS', 'Argentine Peso', '$'],
            ['CLP', 'Chilean Peso', '$'],
            ['COP', 'Colombian Peso', '$'],
            ['PEN', 'Peruvian Sol', 'S/'],
            ['UYU', 'Uruguayan Peso', '$U'],
            ['JMD', 'Jamaican Dollar', 'J$'],
            ['TTD', 'Trinidad & Tobago Dollar', 'TT$'],
            ['ISK', 'Icelandic Krona', 'kr'],
            ['HRK', 'Croatian Kuna', 'kn'],
            ['RSD', 'Serbian Dinar', 'дин.'],
            ['GEL', 'Georgian Lari', '₾'],
            ['AZN', 'Azerbaijani Manat', '₼'],
            ['KZT', 'Kazakhstani Tenge', '₸'],
            ['UZS', 'Uzbekistani Som', 'soʻm'],
            ['JOD', 'Jordanian Dinar', 'JD'],
            ['LBP', 'Lebanese Pound', 'ل.ل'],
            ['IQD', 'Iraqi Dinar', 'ع.د'],
            ['IRR', 'Iranian Rial', '﷼'],
            ['AFN', 'Afghan Afghani', '؋'],
            ['BND', 'Brunei Dollar', 'B$'],
            ['FJD', 'Fijian Dollar', 'FJ$'],
            ['MUR', 'Mauritian Rupee', '₨'],
            ['SCR', 'Seychellois Rupee', '₨'],
            ['XOF', 'West African CFA Franc', 'CFA'],
            ['XAF', 'Central African CFA Franc', 'FCFA'],
            ['SLE', 'Sierra Leonean Leone', 'Le'],
        ];

        $rows = array_map(fn ($c) => [
            'code'       => $c[0],
            'name'       => $c[1],
            'symbol'     => $c[2],
            'is_active'  => true,
            'created_at' => $now,
            'updated_at' => $now,
        ], $currencies);

        DB::table('currencies')->upsert($rows, ['code'], ['name', 'symbol', 'is_active', 'updated_at']);

        $inrId = DB::table('currencies')->where('code', 'INR')->value('id');

        Schema::table('restaurant_master', function (Blueprint $table) {
            if (!Schema::hasColumn('restaurant_master', 'currency_id')) {
                $table->unsignedBigInteger('currency_id')->nullable()->after('vat_percentage');
                $table->index('currency_id');
            }
            if (!Schema::hasColumn('restaurant_master', 'currency_code')) {
                $table->string('currency_code', 10)->default('INR')->after('currency_id');
            }
            if (!Schema::hasColumn('restaurant_master', 'currency_symbol')) {
                $table->string('currency_symbol', 16)->default('₹')->after('currency_code');
            }
        });

        if ($inrId) {
            DB::table('restaurant_master')
                ->whereNull('currency_id')
                ->update([
                    'currency_id'     => $inrId,
                    'currency_code'   => 'INR',
                    'currency_symbol' => '₹',
                ]);
        }
    }

    public function down()
    {
        Schema::table('restaurant_master', function (Blueprint $table) {
            if (Schema::hasColumn('restaurant_master', 'currency_symbol')) {
                $table->dropColumn('currency_symbol');
            }
            if (Schema::hasColumn('restaurant_master', 'currency_code')) {
                $table->dropColumn('currency_code');
            }
            if (Schema::hasColumn('restaurant_master', 'currency_id')) {
                $table->dropIndex(['currency_id']);
                $table->dropColumn('currency_id');
            }
        });

        Schema::dropIfExists('currencies');
    }
};
