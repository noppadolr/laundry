<?php

namespace Database\Seeders;

use App\Enums\UserRole;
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

        foreach (['DEMO1' => 'หอผู้ป่วยทดลอง 1', 'DEMO2' => 'หอผู้ป่วยทดลอง 2'] as $code => $name) {
            OrgUnit::query()->firstOrCreate(['code' => $code], ['name' => $name, 'par_kg' => 40]);
        }

        foreach (UserRole::cases() as $role) {
            User::query()->firstOrCreate(['username' => 'demo.'.$role->value], [
                'name' => 'ทดลอง '.$role->label(),
                'role' => $role,
                'org_unit_id' => $role === UserRole::Ward ? OrgUnit::query()->where('code', 'DEMO1')->value('id') : null,
                'must_change_password' => false,
                'password' => self::PASSWORD,
            ]);
        }
    }
}
