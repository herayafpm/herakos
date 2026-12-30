<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->string('late_fee_type', 10)->default('none')->after('dp_value');
            $table->decimal('late_fee_value', 14, 2)->default(0)->after('late_fee_type');
            $table->unsignedInteger('late_fee_grace_days')->default(0)->after('late_fee_value');
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->decimal('late_fee_amount', 14, 2)->default(0)->after('amount');
            $table->timestamp('late_fee_applied_at')->nullable()->after('late_fee_amount');
        });
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->dropColumn(['late_fee_type', 'late_fee_value', 'late_fee_grace_days']);
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn(['late_fee_amount', 'late_fee_applied_at']);
        });
    }
};
