<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            if (! Schema::hasColumn('clients', 'overdue_notices_overide')) {
                $table->boolean('overdue_notices_overide')->default(false)->after('late_fee_overide');
            }
            if (! Schema::hasColumn('clients', 'separate_invoices')) {
                $table->boolean('separate_invoices')->default(false)->after('overdue_notices_overide');
            }
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $cols = array_filter([
                Schema::hasColumn('clients', 'overdue_notices_overide') ? 'overdue_notices_overide' : null,
                Schema::hasColumn('clients', 'separate_invoices') ? 'separate_invoices' : null,
            ]);
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
