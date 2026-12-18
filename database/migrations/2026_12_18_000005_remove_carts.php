<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. The net weight of every receipt is kept.
     */
    public function up(): void
    {
        Schema::table('soiled_receipts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cart_id');
            $table->dropColumn(['gross_kg', 'tare_kg']);
        });

        Schema::table('org_units', function (Blueprint $table) {
            $table->dropConstrainedForeignId('default_cart_id');
        });

        Schema::dropIfExists('carts');
    }

    /**
     * Reverse the migrations. Only the structure comes back, so the columns of existing receipts stay empty.
     */
    public function down(): void
    {
        Schema::create('carts', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->decimal('tare_kg', 6, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('org_units', function (Blueprint $table) {
            $table->foreignId('default_cart_id')->nullable()->constrained('carts')->restrictOnDelete();
        });

        Schema::table('soiled_receipts', function (Blueprint $table) {
            $table->foreignId('cart_id')->nullable()->constrained()->restrictOnDelete();
            $table->decimal('gross_kg', 7, 2)->nullable();
            $table->decimal('tare_kg', 6, 2)->nullable();
        });
    }
};
