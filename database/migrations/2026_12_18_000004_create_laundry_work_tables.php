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
        Schema::create('shift_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->date('work_date')->index();
            $table->foreignId('shift_id')->constrained()->restrictOnDelete();
            $table->string('zone', 20);
            $table->decimal('regular_hours', 4, 2);
            $table->decimal('ot_hours', 4, 2)->default(0);
            $table->timestamps();

            $table->unique(['user_id', 'work_date', 'shift_id']);
        });

        Schema::create('soiled_receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('org_unit_id')->constrained()->restrictOnDelete();
            $table->foreignId('cart_id')->constrained()->restrictOnDelete();
            $table->string('linen_type', 20);
            $table->decimal('gross_kg', 7, 2);
            $table->decimal('tare_kg', 6, 2);
            $table->decimal('net_kg', 7, 2);
            $table->dateTime('received_at')->index();
            $table->boolean('needs_review')->default(false)->index();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('wash_loads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('machine_id')->constrained()->restrictOnDelete();
            $table->foreignId('wash_program_id')->constrained()->restrictOnDelete();
            $table->foreignId('rewash_of_id')->nullable()->constrained('wash_loads')->restrictOnDelete();
            $table->string('linen_type', 20);
            $table->decimal('load_kg', 6, 2);
            $table->boolean('load_is_default')->default(false);
            $table->decimal('required_temp_c', 4, 1);
            $table->unsignedSmallInteger('required_minutes');
            $table->decimal('hold_temp_c', 4, 1)->nullable();
            $table->unsignedSmallInteger('hold_minutes')->nullable();
            $table->string('status', 20);
            $table->boolean('needs_review')->default(false)->index();
            $table->dateTime('started_at')->index();
            $table->dateTime('ended_at')->nullable()->index();
            $table->foreignId('started_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('ended_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['machine_id', 'status']);
            $table->index(['status', 'ended_at']);
        });

        Schema::create('dry_loads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('machine_id')->constrained()->restrictOnDelete();
            $table->decimal('dry_kg', 6, 2)->nullable();
            $table->boolean('needs_review')->default(false)->index();
            $table->dateTime('started_at')->index();
            $table->dateTime('ended_at')->nullable()->index();
            $table->dateTime('cancelled_at')->nullable();
            $table->foreignId('started_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('ended_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['machine_id', 'ended_at']);
        });

        Schema::create('dry_load_wash_load', function (Blueprint $table) {
            $table->foreignId('dry_load_id')->constrained()->restrictOnDelete();
            $table->foreignId('wash_load_id')->constrained()->restrictOnDelete();
            $table->boolean('is_fully_moved');

            $table->primary(['dry_load_id', 'wash_load_id']);
        });

        Schema::create('review_flags', function (Blueprint $table) {
            $table->id();
            $table->morphs('reviewable');
            $table->string('reason', 50);
            $table->string('detail', 500)->nullable();
            $table->boolean('is_urgent')->default(false);
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('reviewed_at')->nullable();
            $table->string('review_note', 500)->nullable();
            $table->timestamps();

            $table->index(['reviewed_at', 'is_urgent']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dry_load_wash_load');
        Schema::dropIfExists('dry_loads');
        Schema::dropIfExists('wash_loads');
        Schema::dropIfExists('soiled_receipts');
        Schema::dropIfExists('shift_attendances');
        Schema::dropIfExists('review_flags');
    }
};
