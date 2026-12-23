<?php

use App\Enums\LinenRequestStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\AuditLog;
use App\Models\LinenRequest;
use App\Models\OrgUnit;
use App\Models\ShiftAttendance;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\LinenRequestService;
use App\Services\StockService;

beforeEach(function () {
    $this->ward = User::factory()->ward()->create();
    $this->requests = app(LinenRequestService::class);
});

test('a request is issued by its real weight and received by the ward', function () {
    $staff = ShiftAttendance::factory()->create(['zone' => 'clean'])->user;
    app(StockService::class)->purchase(100, null, null, $staff);

    $request = $this->requests->request(30, null, $this->ward);
    $this->requests->issue($request, 28.5, $staff);
    $this->requests->confirmReceipt($request, $this->ward);

    expect($request->refresh())
        ->status->toBe(LinenRequestStatus::Received)
        ->requested_kg->toBe(30.0)
        ->issued_kg->toBe(28.5)
        ->needs_review->toBeFalse();
    expect(app(StockService::class)->balance())->toBe(71.5);
});

test('linen can be issued when the recorded balance is too low', function () {
    $this->requests->issue(LinenRequest::factory()->create(), 20, User::factory()->create());

    expect(app(StockService::class)->balance())->toBe(-20.0);
});

test('issuing outside a clean zone shift is marked for review', function () {
    $request = $this->requests->issue(LinenRequest::factory()->create(), 20, User::factory()->create());

    expect($request->refresh()->needs_review)->toBeTrue();
});

test('a request is issued only once', function () {
    $request = LinenRequest::factory()->create();
    $staff = User::factory()->create();
    $this->requests->issue($request, 20, $staff);

    expect(fn () => $this->requests->issue($request, 20, $staff))->toThrow(BusinessRuleException::class);
    expect(StockMovement::count())->toBe(1);
});

test('a ward has one waiting request at a time', function () {
    $this->requests->request(30, null, $this->ward);

    expect(fn () => $this->requests->request(30, null, $this->ward))->toThrow(BusinessRuleException::class, 'รอจ่ายอยู่แล้ว');
});

test('an account without an active ward cannot request linen', function () {
    $closed = User::factory()->ward(OrgUnit::factory()->inactive()->create())->create();
    $unassigned = User::factory()->ward()->create(['org_unit_id' => null]);

    expect(fn () => $this->requests->request(30, null, $closed))->toThrow(BusinessRuleException::class);
    expect(fn () => $this->requests->request(30, null, $unassigned))->toThrow(BusinessRuleException::class);
});

test('only a waiting request can be cancelled, with a reason that is audited', function () {
    $request = $this->requests->request(30, null, $this->ward);

    expect(fn () => $this->requests->cancel($request, ' ', $this->ward))->toThrow(BusinessRuleException::class);
    $this->requests->cancel($request, 'ขอผิด', $this->ward);

    expect($request->refresh()->status)->toBe(LinenRequestStatus::Cancelled);
    expect(AuditLog::query()->where('action', 'linen-request.cancelled')->sole()->reason)->toBe('ขอผิด');
    expect(fn () => $this->requests->cancel(LinenRequest::factory()->issued()->create(), 'ขอผิด', User::factory()->create()))
        ->toThrow(BusinessRuleException::class);
});

test('a ward cannot cancel or receive the request of another ward', function () {
    expect(fn () => $this->requests->cancel(LinenRequest::factory()->create(), 'ขอผิด', $this->ward))
        ->toThrow(BusinessRuleException::class, 'หอผู้ป่วยอื่น');
    expect(fn () => $this->requests->confirmReceipt(LinenRequest::factory()->issued()->create(), $this->ward))
        ->toThrow(BusinessRuleException::class, 'หอผู้ป่วยอื่น');
});
