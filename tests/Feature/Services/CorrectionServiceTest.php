<?php

use App\Data\ReceiptData;
use App\Data\WashCorrectionData;
use App\Enums\LinenType;
use App\Enums\ReviewReason;
use App\Enums\WashLoadStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\AuditLog;
use App\Models\DryLoad;
use App\Models\SoiledReceipt;
use App\Models\User;
use App\Models\WashLoad;
use App\Services\CorrectionService;

function washCorrection(float $temperature, int $minutes, LinenType $linenType = LinenType::General): WashCorrectionData
{
    return new WashCorrectionData($linenType, 72, $temperature, $minutes);
}

test('a correction without a reason changes nothing', function () {
    $load = WashLoad::factory()->passed()->create();
    $receipt = SoiledReceipt::factory()->create();
    $dryLoad = DryLoad::factory()->finished()->create();
    $supervisor = User::factory()->supervisor()->create();
    $service = app(CorrectionService::class);

    expect(fn () => $service->correctWashLoad($load, washCorrection(60, 10), ' ', $supervisor))->toThrow(BusinessRuleException::class);
    expect(fn () => $service->correctDryLoad($dryLoad, 10, '', $supervisor))->toThrow(BusinessRuleException::class);
    expect(fn () => $service->correctReceipt(
        $receipt,
        new ReceiptData($receipt->org_unit_id, $receipt->cart_id, LinenType::General, 99),
        '',
        $supervisor,
    ))->toThrow(BusinessRuleException::class);

    expect($load->refresh()->hold_temp_c)->toBe(71.0);
    $this->assertDatabaseEmpty('audit_logs');
});

test('correcting a receipt recalculates the net weight and records old and new values', function () {
    $receipt = SoiledReceipt::factory()->create();
    $supervisor = User::factory()->supervisor()->create();

    app(CorrectionService::class)->correctReceipt(
        $receipt,
        new ReceiptData($receipt->org_unit_id, $receipt->cart_id, LinenType::General, 80),
        'อ่านตาชั่งผิด',
        $supervisor,
    );

    $log = AuditLog::sole();
    expect($receipt->refresh()->net_kg)->toBe(60.0);
    expect($log->user_id)->toBe($supervisor->id);
    expect($log->reason)->toBe('อ่านตาชั่งผิด');
    expect($log->old_values)->toEqual(['gross_kg' => 70, 'net_kg' => 50]);
    expect($log->new_values)->toEqual(['gross_kg' => 80, 'net_kg' => 60]);
});

test('correcting the measured values recalculates the result of a load that was not dried', function (string $state, float $temperature, WashLoadStatus $expected) {
    $load = WashLoad::factory()->{$state}()->create();

    app(CorrectionService::class)->correctWashLoad($load, washCorrection($temperature, 25), 'จดผิด', User::factory()->supervisor()->create());

    expect($load->refresh()->status)->toBe($expected);
})->with([
    'passed becomes hold' => ['passed', 70.9, WashLoadStatus::Hold],
    'hold becomes passed' => ['hold', 71.0, WashLoadStatus::Passed],
]);

test('a dried load that no longer passes keeps its history and becomes urgent', function () {
    $load = WashLoad::factory()->dried()->create();

    app(CorrectionService::class)->correctWashLoad($load, washCorrection(65, 25), 'ตรวจกราฟแล้ว', User::factory()->supervisor()->create());

    $flag = $load->reviewFlags()->sole();
    expect($load->refresh()->status)->toBe(WashLoadStatus::Dried);
    expect($load->needs_review)->toBeTrue();
    expect($flag->reason)->toBe(ReviewReason::FailedAfterDrying);
    expect($flag->is_urgent)->toBeTrue();
});

test('a partly dried load that no longer passes cannot be dried further and becomes urgent', function () {
    $load = WashLoad::factory()->passed()->create();
    DryLoad::factory()->finished()->hasAttached($load, ['is_fully_moved' => false])->create();

    app(CorrectionService::class)->correctWashLoad($load, washCorrection(65, 25), 'จดผิด', User::factory()->supervisor()->create());

    expect($load->refresh()->status)->toBe(WashLoadStatus::Hold);
    expect($load->reviewFlags()->sole()->reason)->toBe(ReviewReason::FailedAfterDrying);
});

test('changing the linen to infectious is urgent when the program did not allow it', function () {
    $load = WashLoad::factory()->passed()->create();

    app(CorrectionService::class)->correctWashLoad(
        $load,
        washCorrection(71, 25, LinenType::Infectious),
        'เลือกประเภทผิด',
        User::factory()->supervisor()->create(),
    );

    expect($load->reviewFlags()->sole()->reason)->toBe(ReviewReason::ProgramNotForInfectious);
});

test('a running load cannot be corrected', function () {
    $load = WashLoad::factory()->create();

    expect(fn () => app(CorrectionService::class)->correctWashLoad($load, washCorrection(71, 25), 'ทดสอบ', User::factory()->create()))
        ->toThrow(BusinessRuleException::class);
});
