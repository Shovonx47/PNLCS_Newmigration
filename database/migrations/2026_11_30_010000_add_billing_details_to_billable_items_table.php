<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('billable_items', function (Blueprint $table) {
            $table->unsignedBigInteger('product_id')->nullable()->after('client_id');
            $table->decimal('quantity', 10, 2)->default(0)->after('description');
            $table->string('unit', 10)->default('hours')->after('quantity');
            $table->decimal('rate', 15, 2)->default(0)->after('amount');
            $table->string('invoice_action', 32)->default('dont_invoice')->after('rate');
            $table->unsignedInteger('invoice_count')->default(0)->after('invoice_action');
            $table->unsignedInteger('recur_interval')->default(0)->after('recur_for');
        });
    }

    public function down(): void
    {
        Schema::table('billable_items', function (Blueprint $table) {
            $table->dropColumn(['product_id', 'quantity', 'unit', 'rate', 'invoice_action', 'invoice_count', 'recur_interval']);
        });
    }
};
