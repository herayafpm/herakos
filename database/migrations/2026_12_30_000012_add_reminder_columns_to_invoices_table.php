<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->timestamp('reminder_h3_at')->nullable()->after('notes');
            $table->timestamp('reminder_due_at')->nullable()->after('reminder_h3_at');
            $table->timestamp('reminder_overdue_at')->nullable()->after('reminder_due_at');
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn(['reminder_h3_at', 'reminder_due_at', 'reminder_overdue_at']);
        });
    }
};
