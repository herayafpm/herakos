<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bank_mutations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->nullable()->constrained()->nullOnDelete();
            $table->date('mutation_date');
            $table->decimal('amount', 14, 2);
            $table->string('bank_name', 100)->nullable();
            $table->string('method', 20)->default('transfer');
            $table->text('description')->nullable();
            $table->string('reference', 120)->nullable();
            $table->string('raw_hash', 64)->unique();
            $table->string('status', 20)->default('unmatched');
            $table->foreignId('matched_invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
            $table->foreignId('matched_payment_id')->nullable()->constrained('payments')->nullOnDelete();
            $table->foreignId('matched_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('matched_at')->nullable();
            $table->string('note', 500)->nullable();
            $table->timestamps();

            $table->index(['status', 'property_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_mutations');
    }
};
