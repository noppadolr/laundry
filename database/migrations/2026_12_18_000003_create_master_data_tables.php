<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('carts', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->decimal('tare_kg', 6, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('org_units', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->foreignId('default_cart_id')->nullable()->constrained('carts')->restrictOnDelete();
            $table->ulid('qr_token')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('machines', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name');
            $table->string('type', 20)->index();
            $table->decimal('capacity_lb', 6, 1);
            $table->decimal('capacity_kg', 6, 1);
            $table->unsignedTinyInteger('default_load_pct')->default(80);
            $table->boolean('capacity_verified')->default(true);
            $table->string('status', 20)->default('active');
            $table->string('status_reason')->nullable();
            $table->string('asset_no', 100)->nullable();
            $table->ulid('qr_token')->unique();
            $table->timestamps();
        });

        Schema::create('wash_programs', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->decimal('min_temp_c', 4, 1);
            $table->unsignedSmallInteger('min_hold_minutes');
            $table->boolean('allow_infectious')->default(false);
            $table->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('shifts', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->time('start_time');
            $table->time('end_time');
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 50);
            $table->decimal('value', 10, 2);
            $table->date('effective_from');
            $table->timestamps();

            $table->unique(['key', 'effective_from']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shifts');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('wash_programs');
        Schema::dropIfExists('machines');
        Schema::dropIfExists('org_units');
        Schema::dropIfExists('carts');
    }
};
