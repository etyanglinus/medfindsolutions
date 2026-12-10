<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * School packages were first seeded with the supplier prices. The Healthcare Courses brief sets:
 * Standard KSh 5,000 / 3 months, Premium KSh 10,000 / 3 months, Executive KSh 15,000 / 6 months.
 * Only rows still holding the old seeded price and duration are changed, so a price an admin chose on purpose stays.
 * Existing subscriptions keep what they paid for; this affects new purchases and renewals.
 */
return new class extends Migration
{
    private array $fixes = [
        // code => [old price, old months, new price, new months]
        'standard' => [3000, 1, 5000, 3],
        'premium' => [5000, 3, 10000, 3],
        'executive' => [8000, 6, 15000, 6],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('subscription_packages')) return;
        foreach ($this->fixes as $code => [$oldPrice, $oldMonths, $newPrice, $newMonths]) {
            DB::table('subscription_packages')->where('provider_type', 'school')->where('code', $code)
                ->where('price', $oldPrice)->where('duration_months', $oldMonths)
                ->update(['price' => $newPrice, 'duration_months' => $newMonths, 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('subscription_packages')) return;
        foreach ($this->fixes as $code => [$oldPrice, $oldMonths, $newPrice, $newMonths]) {
            DB::table('subscription_packages')->where('provider_type', 'school')->where('code', $code)
                ->where('price', $newPrice)->where('duration_months', $newMonths)
                ->update(['price' => $oldPrice, 'duration_months' => $oldMonths, 'updated_at' => now()]);
        }
    }
};
