<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 50)->nullable()->unique()->after('name');
            $table->string('role', 20)->default('staff')->index()->after('username');
            $table->boolean('is_active')->default(true)->after('role');
            $table->boolean('must_change_password')->default(true)->after('is_active');
            $table->string('email')->nullable()->change();
        });

        DB::table('users')->whereNull('username')->orderBy('id')->each(function (object $user) {
            $username = Str::limit(Str::lower(Str::before((string) $user->email, '@')), 40, '');

            if ($username === '' || DB::table('users')->where('username', $username)->exists()) {
                $username .= 'user'.$user->id;
            }

            DB::table('users')->where('id', $user->id)->update(['username' => $username]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 50)->nullable(false)->change();
        });
    }

    /**
     * Reverse the migrations. The email column stays nullable so no account is lost.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropIndex(['role']);
            $table->dropColumn(['username', 'role', 'is_active', 'must_change_password']);
        });
    }
};
