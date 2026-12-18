<?php

use App\Data\WashProgramData;
use App\Exceptions\BusinessRuleException;
use App\Models\User;
use App\Models\WashProgram;
use App\Services\WashProgramService;

test('changing any criterion removes the approval', function (WashProgramData $data) {
    $program = WashProgram::factory()->approved()->create();

    app(WashProgramService::class)->save($data, User::factory()->admin()->create(), $program);

    $program->refresh();
    expect($program->approved_at)->toBeNull();
    expect($program->approved_by)->toBeNull();
})->with([
    'temperature' => [new WashProgramData('A', 72, 25, false)],
    'minutes' => [new WashProgramData('A', 71, 20, false)],
    'infectious linen' => [new WashProgramData('A', 71, 25, true)],
]);

test('changing only the name keeps the approval', function () {
    $program = WashProgram::factory()->approved()->create();

    app(WashProgramService::class)->save(new WashProgramData('ชื่อใหม่', 71, 25, false), User::factory()->admin()->create(), $program);

    expect($program->refresh()->isApproved())->toBeTrue();
});

test('criteria that changed after the approver opened the page are not approved', function () {
    $seen = WashProgram::factory()->create();
    WashProgram::query()->findOrFail($seen->id)->update(['min_temp_c' => 60]);

    expect(fn () => app(WashProgramService::class)->approve($seen, User::factory()->infectionControl()->create()))
        ->toThrow(BusinessRuleException::class, 'เพิ่งถูกแก้ไข');
    expect($seen->refresh()->isApproved())->toBeFalse();
});

test('approval and its withdrawal are audited', function () {
    $program = WashProgram::factory()->create();
    $nurse = User::factory()->infectionControl()->create();
    $service = app(WashProgramService::class);

    $service->approve($program, $nurse);
    expect($program->refresh()->approved_by)->toBe($nurse->id);

    $service->revoke($program, 'เครื่องวัดคลาดเคลื่อน', $nurse);
    expect($program->refresh()->isApproved())->toBeFalse();
    $this->assertDatabaseHas('audit_logs', ['action' => 'program.revoked', 'reason' => 'เครื่องวัดคลาดเคลื่อน']);
});
