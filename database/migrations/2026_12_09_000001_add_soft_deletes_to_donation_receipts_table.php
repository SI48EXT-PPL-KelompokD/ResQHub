<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('donation_receipts', 'deleted_at')) {
            Schema::table('donation_receipts', function (Blueprint $table) {
                $table->softDeletes()->after('cancel_reason');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('donation_receipts', 'deleted_at')) {
            Schema::table('donation_receipts', function (Blueprint $table) {
                $table->dropSoftDeletes();
            });
        }
    }
};
