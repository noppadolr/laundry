<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('org_units', function (Blueprint $table) {
            $table->decimal('par_kg', 7, 2)->nullable();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('org_unit_id')->nullable()->constrained()->restrictOnDelete();
        });

        Schema::create('linen_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('org_unit_id')->constrained()->restrictOnDelete();
            $table->string('status', 20);
            $table->decimal('requested_kg', 7, 2);
            $table->string('note', 500)->nullable();
            $table->dateTime('requested_at');
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->decimal('issued_kg', 7, 2)->nullable();
            $table->dateTime('issued_at')->nullable()->index();
            $table->foreignId('issued_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('received_at')->nullable();
            $table->foreignId('received_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('cancelled_at')->nullable();
            $table->boolean('needs_review')->default(false);
            $table->timestamps();

            $table->index(['status', 'requested_at']);
            $table->index(['org_unit_id', 'status']);
        });

        Schema::create('linen_stocks', function (Blueprint $table) {
            $table->id();
            $table->decimal('balance_kg', 10, 2)->default(0);
            $table->timestamps();
        });

        // The single row that every movement locks, so that the balance stays right when people record at once.
        DB::table('linen_stocks')->insert(['balance_kg' => 0, 'created_at' => now(), 'updated_at' => now()]);

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->string('type', 30);
            $table->decimal('kg', 9, 2);
            $table->decimal('balance_kg', 10, 2);
            $table->foreignId('dry_load_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('linen_request_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('disposal_reason', 30)->nullable();
            $table->decimal('total_cost', 12, 2)->nullable();
            $table->string('note', 500)->nullable();
            $table->dateTime('recorded_at')->index();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->nullable();
        });
    }

    /**
     * Reverse the migrations. All stock records are lost.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('linen_stocks');
        Schema::dropIfExists('linen_requests');

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('org_unit_id');
        });

        Schema::table('org_units', function (Blueprint $table) {
            $table->dropColumn('par_kg');
        });
    }
};
