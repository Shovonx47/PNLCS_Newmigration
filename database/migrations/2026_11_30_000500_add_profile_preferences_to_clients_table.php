<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            if (! Schema::hasColumn('clients', 'email_preferences')) {
                $table->json('email_preferences')->nullable()->after('separate_invoices');
            }
            if (! Schema::hasColumn('clients', 'allow_sso')) {
                $table->boolean('allow_sso')->default(true)->after('email_preferences');
            }
            if (! Schema::hasColumn('clients', 'billing_contact_id')) {
                $table->unsignedBigInteger('billing_contact_id')->nullable()->after('allow_sso');
            }
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $cols = array_filter([
                Schema::hasColumn('clients', 'email_preferences') ? 'email_preferences' : null,
                Schema::hasColumn('clients', 'allow_sso') ? 'allow_sso' : null,
                Schema::hasColumn('clients', 'billing_contact_id') ? 'billing_contact_id' : null,
            ]);

            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
