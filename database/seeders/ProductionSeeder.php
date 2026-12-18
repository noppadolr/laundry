<?php

namespace Database\Seeders;

use App\Enums\MachineStatus;
use App\Enums\MachineType;
use App\Enums\SettingKey;
use App\Models\Machine;
use App\Models\Setting;
use App\Models\Shift;
use App\Models\WashProgram;
use Illuminate\Database\Seeder;

/**
 * Reference data of the hospital. Running it again adds what is missing and never overwrites edited values.
 */
class ProductionSeeder extends Seeder
{
    /**
     * The first day covered by the initial settings, so that reports of earlier days also find a value.
     */
    public const SETTINGS_EFFECTIVE_FROM = '2026-01-01';

    public function run(): void
    {
        $this->seedMachines();
        $this->seedPrograms();
        $this->seedShifts();
        $this->seedSettings();
    }

    private function seedMachines(): void
    {
        $machines = [
            ['W1', MachineType::Washer, 200, 90],
            ['W2', MachineType::Washer, 125, 56],
            ['W3', MachineType::Washer, 125, 56],
            ['W4', MachineType::Washer, 200, 90],
            ['W5', MachineType::Washer, 50, 23],
            ['D1', MachineType::Dryer, 100, 45],
            ['D2', MachineType::Dryer, 100, 45],
            ['D3', MachineType::Dryer, 200, 90],
            ['D4', MachineType::Dryer, 200, 90],
            ['D5', MachineType::Dryer, 200, 90],
        ];

        foreach ($machines as [$code, $type, $pounds, $kilograms]) {
            Machine::query()->firstOrCreate(['code' => $code], [
                'name' => $type->label().' '.$code,
                'type' => $type,
                'capacity_lb' => $pounds,
                'capacity_kg' => $kilograms,
                'default_load_pct' => (int) SettingKey::DefaultLoadPct->default(),
                'capacity_verified' => ! in_array($code, ['D1', 'D2'], true),
                'status' => $code === 'D5' ? MachineStatus::Inactive : MachineStatus::Active,
                'status_reason' => $code === 'D5' ? 'ยังไม่ได้เปิดใช้งาน' : null,
            ]);
        }
    }

    private function seedPrograms(): void
    {
        foreach (['ผ้าทั่วไป' => false, 'ผ้าติดเชื้อ' => true] as $name => $allowInfectious) {
            WashProgram::query()->firstOrCreate(['name' => $name], [
                'min_temp_c' => 71,
                'min_hold_minutes' => 25,
                'allow_infectious' => $allowInfectious,
            ]);
        }
    }

    private function seedShifts(): void
    {
        $shifts = [
            ['เวรเช้า', '05:00', '13:00'],
            ['เวรกลางวัน', '08:00', '16:00'],
            ['เวรบ่าย', '12:00', '20:00'],
        ];

        foreach ($shifts as [$name, $start, $end]) {
            Shift::query()->firstOrCreate(['name' => $name], ['start_time' => $start, 'end_time' => $end]);
        }
    }

    private function seedSettings(): void
    {
        foreach (SettingKey::cases() as $key) {
            if (Setting::query()->where('key', $key)->doesntExist()) {
                Setting::query()->create([
                    'key' => $key,
                    'value' => $key->default(),
                    'effective_from' => self::SETTINGS_EFFECTIVE_FROM,
                ]);
            }
        }
    }
}
