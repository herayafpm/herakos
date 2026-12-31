<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organizations', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('slug', 160)->unique();
            $table->unsignedBigInteger('owner_user_id')->nullable()->index();
            $table->string('plan', 20)->default('starter');
            $table->string('subscription_status', 20)->default('trial');
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('subscription_ends_at')->nullable();
            $table->string('requested_plan', 20)->nullable();
            $table->timestamp('requested_at')->nullable();
            $table->string('notes', 500)->nullable();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('organization_id')->nullable()->after('id')->index();
            $table->boolean('is_platform_admin')->default(false)->after('organization_id');
        });

        Schema::table('properties', function (Blueprint $table) {
            $table->unsignedBigInteger('organization_id')->nullable()->after('id')->index();
        });

        Schema::table('bank_mutations', function (Blueprint $table) {
            $table->unsignedBigInteger('organization_id')->nullable()->after('id')->index();
        });

        Schema::table('activity_logs', function (Blueprint $table) {
            $table->unsignedBigInteger('organization_id')->nullable()->after('id')->index();
        });

        // Backfill data lama ke organisasi default agar instalasi yang sudah berjalan tetap berfungsi.
        $organizationId = DB::table('organizations')->insertGetId([
            'name' => 'Herakos',
            'slug' => 'herakos',
            'plan' => 'business',
            'subscription_status' => 'active',
            'trial_ends_at' => null,
            'subscription_ends_at' => now()->addYears(10),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('users')->whereNull('is_platform_admin')->orWhere('is_platform_admin', false)->update(['organization_id' => $organizationId]);
        DB::table('properties')->whereNull('organization_id')->update(['organization_id' => $organizationId]);
        DB::table('bank_mutations')->whereNull('organization_id')->update(['organization_id' => $organizationId]);
        DB::table('activity_logs')->whereNull('organization_id')->update(['organization_id' => $organizationId]);

        $ownerId = DB::table('users')->where('role', 'manager')->orderBy('id')->value('id');

        if ($ownerId) {
            DB::table('organizations')->where('id', $organizationId)->update(['owner_user_id' => $ownerId]);
        }
    }

    public function down(): void
    {
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->dropIndex(['organization_id']);
            $table->dropColumn('organization_id');
        });

        Schema::table('bank_mutations', function (Blueprint $table) {
            $table->dropIndex(['organization_id']);
            $table->dropColumn('organization_id');
        });

        Schema::table('properties', function (Blueprint $table) {
            $table->dropIndex(['organization_id']);
            $table->dropColumn('organization_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['organization_id']);
            $table->dropColumn(['organization_id', 'is_platform_admin']);
        });

        Schema::dropIfExists('organizations');
    }
};
