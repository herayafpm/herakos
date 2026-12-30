<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('rental_type')->default('per_kamar');
            $table->string('billing_cycle')->default('monthly');
            $table->decimal('price', 14, 2);
            $table->decimal('deposit', 14, 2)->default(0);
            $table->string('size_sqm', 20)->nullable();
            $table->unsignedTinyInteger('capacity')->default(1);
            $table->text('description')->nullable();
            $table->string('status')->default('active');
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['property_id', 'name']);
            $table->index(['property_id', 'status']);
        });

        Schema::create('facility_unit', function (Blueprint $table) {
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('facility_id')->constrained()->cascadeOnDelete();
            $table->primary(['unit_id', 'facility_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('facility_unit');
        Schema::dropIfExists('units');
    }
};
