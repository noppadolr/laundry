<?php

use App\Enums\LinenType;
use App\Models\DryLoad;
use App\Models\Machine;
use App\Models\OrgUnit;
use App\Models\ShiftAttendance;
use App\Models\SoiledReceipt;
use App\Models\User;
use App\Models\WashLoad;
use App\Services\ExecutiveSummaryService;

beforeEach(function () {
    $this->travelTo('2026-06-30 15:00:00');
});

test('guests see a page with a login button and dashes when there is no data', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('href="'.route('login').'"', false)
        ->assertSee('01/06/2569 – 30/06/2569')
        ->assertSee('ยังไม่มีการบันทึกข้อมูลในช่วงนี้')
        ->assertSeeInOrder(['สัดส่วนผ้าติดเชื้อ', '-', 'รอบซักที่ผ่านเกณฑ์', '-'])
        ->assertDontSee('ไม่มีเรื่องที่ต้องติดตาม');
});

test('guests see totals and wards but no machine or person', function () {
    $ward = OrgUnit::factory()->create(['name' => 'อายุรกรรมชาย']);
    $user = User::factory()->create(['name' => 'สมหญิง ทดสอบ']);
    $machine = Machine::factory()->down('รออะไหล่ลับ')->create(['name' => 'เครื่องซักลับ']);
    SoiledReceipt::factory()->for($ward)->create(['net_kg' => 300]);
    SoiledReceipt::factory()->for($ward)->create(['net_kg' => 100, 'linen_type' => LinenType::Infectious]);
    WashLoad::factory()->for($machine)->hold()->create(['started_by' => $user->id]);

    $this->get(route('home'))
        ->assertOk()
        ->assertSeeInOrder(['สัดส่วนผ้าติดเชื้อ', '25.0%'])
        ->assertSeeInOrder(['ผ้าเปื้อนแยกหอผู้ป่วย', 'อายุรกรรมชาย', '400.0', '100.0%'])
        ->assertSee('มีรอบซักที่ไม่ผ่านเกณฑ์ 1 รอบ จาก 1 รอบ')
        ->assertSee('มีเครื่องซักผ้าเสียหรือหยุดใช้ 1 เครื่อง')
        ->assertDontSee('มีเครื่องอบผ้าเสีย')
        ->assertDontSee(['สมหญิง', 'เครื่องซักลับ', 'รออะไหล่ลับ']);
});

test('the change compares complete days with the 30 days before', function () {
    SoiledReceipt::factory()->create(['net_kg' => 100, 'received_at' => '2026-05-31 10:00:00']);
    SoiledReceipt::factory()->create(['net_kg' => 900, 'received_at' => '2026-05-01 10:00:00']);
    SoiledReceipt::factory()->create(['net_kg' => 120, 'received_at' => '2026-06-01 10:00:00']);
    SoiledReceipt::factory()->create(['net_kg' => 5, 'received_at' => '2026-06-30 10:00:00']);

    $summary = app(ExecutiveSummaryService::class)->summary();

    expect($summary->soiledChange)->toEqualWithDelta(0.2, 0.0001);
    expect($summary->total->soiledKg)->toBe(125.0);
});

test('there is no change without an earlier period', function () {
    SoiledReceipt::factory()->create(['received_at' => '2026-06-29 10:00:00']);

    expect(app(ExecutiveSummaryService::class)->summary()->soiledChange)->toBeNull();
});

test('nothing needs attention when washes passed, attendance is recorded and the target is met', function () {
    WashLoad::factory()->passed()->create();
    ShiftAttendance::factory()->create(['work_date' => today()]);
    DryLoad::factory()->create(['started_at' => now()->subMinutes(20), 'ended_at' => now(), 'dry_kg' => 500]);

    expect(app(ExecutiveSummaryService::class)->summary()->attention)->toBe([]);

    $this->get(route('home'))
        ->assertSee('ไม่มีเรื่องที่ต้องติดตามในช่วงนี้')
        ->assertSeeInOrder(['เวลาซักเฉลี่ย', '60.0', 'เวลาอบเฉลี่ย', '20.0']);
});

test('the summary is refreshed after five minutes', function () {
    $this->get(route('home'))->assertSee('ยังไม่มีการบันทึกข้อมูลในช่วงนี้');
    SoiledReceipt::factory()->create();
    $this->get(route('home'))->assertSee('ยังไม่มีการบันทึกข้อมูลในช่วงนี้');

    $this->travel(301)->seconds();

    $this->get(route('home'))->assertDontSee('ยังไม่มีการบันทึกข้อมูลในช่วงนี้');
});
