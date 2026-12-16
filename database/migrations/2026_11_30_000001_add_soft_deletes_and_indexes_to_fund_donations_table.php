<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fund_donations', function (Blueprint $table) {
            $table->timestamp('verified_at')->nullable()->after('verified_by');
            $table->string('cancel_reason', 255)->nullable()->after('note');
            $table->softDeletes();

            $table->index(['donor_id', 'status'], 'fund_donations_donor_status_index');
            $table->index(['disaster_event_id', 'status'], 'fund_donations_event_status_index');
            $table->index(['donation_account_id', 'status'], 'fund_donations_account_status_index');
        });
    }

    public function down(): void
    {
        Schema::table('fund_donations', function (Blueprint $table) {
            $table->dropIndex('fund_donations_donor_status_index');
            $table->dropIndex('fund_donations_event_status_index');
            $table->dropIndex('fund_donations_account_status_index');
            $table->dropSoftDeletes();
            $table->dropColumn(['verified_at', 'cancel_reason']);
        });
    }
};
