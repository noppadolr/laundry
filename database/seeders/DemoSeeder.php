<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Cart;
use App\Models\OrgUnit;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Fictional accounts and wards for trying the system. It refuses to run in production.
 */
class DemoSeeder extends Seeder
{
    public const PASSWORD = 'password';

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('DemoSeeder must not run in production.');
        }

        $this->call(ProductionSeeder::class);

        foreach (UserRole::cases() as $role) {
            User::query()->firstOrCreate(['username' => 'demo.'.$role->value], [
                'name' => 'ทดลอง '.$role->label(),
                'role' => $role,
                'must_change_password' => false,
                'password' => self::PASSWORD,
            ]);
        }

        $cart = Cart::query()->firstOrCreate(['name' => 'รถทดลอง 1'], ['tare_kg' => 20]);

        foreach (['DEMO1' => 'หอทดลอง 1', 'DEMO2' => 'หอทดลอง 2'] as $code => $name) {
            OrgUnit::query()->firstOrCreate(['code' => $code], ['name' => $name, 'default_cart_id' => $cart->id]);
        }
    }
}
