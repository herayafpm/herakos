<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenancies', function (Blueprint $table) {
            $table->decimal('deposit_deduction_amount', 14, 2)->default(0)->after('deposit_amount');
            $table->decimal('deposit_refund_amount', 14, 2)->default(0)->after('deposit_deduction_amount');
            $table->string('deposit_note', 500)->nullable()->after('deposit_refund_amount');
            $table->timestamp('deposit_settled_at')->nullable()->after('deposit_note');
            $table->foreignId('deposit_settled_by')->nullable()->after('deposit_settled_at')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tenancies', function (Blueprint $table) {
            $table->dropConstrainedForeignId('deposit_settled_by');
            $table->dropColumn(['deposit_deduction_amount', 'deposit_refund_amount', 'deposit_note', 'deposit_settled_at']);
        });
    }
};
