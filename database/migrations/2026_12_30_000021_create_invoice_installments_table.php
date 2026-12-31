<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_installments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('installment_no');
            $table->decimal('amount', 14, 2);
            $table->date('due_date');
            $table->timestamps();

            $table->unique(['invoice_id', 'installment_no']);
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->unsignedBigInteger('installment_id')->nullable()->after('invoice_id');
            $table->index('installment_id');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex(['installment_id']);
            $table->dropColumn('installment_id');
        });

        Schema::dropIfExists('invoice_installments');
    }
};
