<?php

namespace App\Services;

use App\Data\ReceiptData;
use App\Data\WashCorrectionData;
use App\Enums\LinenType;
use App\Enums\ReviewReason;
use App\Enums\WashLoadStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Cart;
use App\Models\DryLoad;
use App\Models\Machine;
use App\Models\SoiledReceipt;
use App\Models\User;
use App\Models\WashLoad;
use App\Models\WashProgram;
use Illuminate\Support\Facades\DB;

/**
 * Corrections of recorded values by the supervisor. Every correction needs a reason and is audited.
 */
class CorrectionService
{
    public function __construct(
        private AuditLogger $audit,
        private ReviewService $reviews,
        private WashLoadService $washLoads,
        private DryLoadService $dryLoads,
    ) {}

    public function correctReceipt(SoiledReceipt $receipt, ReceiptData $data, string $reason, User $actor): SoiledReceipt
    {
        $this->ensureReason($reason);

        return DB::transaction(function () use ($receipt, $data, $reason, $actor) {
            $receipt = SoiledReceipt::query()->lockForUpdate()->findOrFail($receipt->id);

            $tareKg = $data->cartId === $receipt->cart_id
                ? $receipt->tare_kg
                : Cart::query()->findOrFail($data->cartId)->tare_kg;

            $receipt->fill([
                'org_unit_id' => $data->orgUnitId,
                'cart_id' => $data->cartId,
                'linen_type' => $data->linenType,
                'gross_kg' => $data->grossKg,
                'tare_kg' => $tareKg,
                'net_kg' => SoiledReceiptService::netKg($data->grossKg, $tareKg),
            ]);
            $this->audit->save($actor, $receipt, 'receipt.corrected', $reason);

            return $receipt;
        });
    }

    /**
     * Correct the measured values and calculate the result again. The status itself cannot be chosen.
     */
    public function correctWashLoad(WashLoad $load, WashCorrectionData $data, string $reason, User $actor): WashLoad
    {
        $this->ensureReason($reason);

        if ($data->loadKg <= 0) {
            throw new BusinessRuleException('น้ำหนักผ้าต้องมากกว่า 0');
        }

        return DB::transaction(function () use ($load, $data, $reason, $actor) {
            $machine = Machine::query()->lockForUpdate()->findOrFail($load->machine_id);
            $load = WashLoad::query()->lockForUpdate()->findOrFail($load->id);

            if (in_array($load->status, [WashLoadStatus::Running, WashLoadStatus::Cancelled], true)) {
                throw new BusinessRuleException('แก้ไขได้เฉพาะรอบที่จบแล้วและไม่ถูกยกเลิก');
            }

            $load->fill([
                'linen_type' => $data->linenType,
                'load_kg' => $data->loadKg,
                'hold_temp_c' => $data->holdTempC,
                'hold_minutes' => $data->holdMinutes,
            ]);

            if ($load->isDirty('load_kg')) {
                $load->load_is_default = false;
            }

            $reasonToReview = $this->recalculateStatus($load);
            $this->audit->save($actor, $load, 'wash.corrected', $reason);

            if ($reasonToReview !== null) {
                $this->reviews->flag(
                    $load,
                    $reasonToReview,
                    "วัดได้ {$load->hold_temp_c}°C {$load->hold_minutes} นาที",
                );
            }

            $program = WashProgram::query()->findOrFail($load->wash_program_id);

            if ($load->linen_type === LinenType::Infectious && ! $program->allow_infectious) {
                $this->reviews->flag($load, ReviewReason::ProgramNotForInfectious, $program->name);
            }

            $this->washLoads->flagOverCapacity($load, $machine);
            $this->washLoads->flagHoldLongerThanWash($load);

            return $load;
        });
    }

    public function correctDryLoad(DryLoad $dryLoad, float $dryKg, string $reason, User $actor): DryLoad
    {
        $this->ensureReason($reason);

        if ($dryKg <= 0) {
            throw new BusinessRuleException('น้ำหนักผ้าแห้งต้องมากกว่า 0');
        }

        return DB::transaction(function () use ($dryLoad, $dryKg, $reason, $actor) {
            $dryLoad = DryLoad::query()->lockForUpdate()->findOrFail($dryLoad->id);

            if ($dryLoad->ended_at === null) {
                throw new BusinessRuleException('แก้ไขได้เฉพาะรอบอบที่จบแล้ว');
            }

            $dryLoad->dry_kg = $dryKg;
            $this->audit->save($actor, $dryLoad, 'dry.corrected', $reason);
            $this->dryLoads->flagOverCapacity($dryLoad, Machine::query()->findOrFail($dryLoad->machine_id));

            return $dryLoad;
        });
    }

    /**
     * Set the new status of a load that is still waiting. Loads that already moved on keep their history.
     */
    private function recalculateStatus(WashLoad $load): ?ReviewReason
    {
        $passes = $load->meetsCriteria();

        if ($load->status === WashLoadStatus::Rewashed) {
            return null;
        }

        $wasDried = $load->status === WashLoadStatus::Dried
            || $load->dryLoads()->whereNull('cancelled_at')->exists();

        if ($passes) {
            if (! $wasDried || $load->status === WashLoadStatus::Hold) {
                $load->status = WashLoadStatus::Passed;
            }

            return null;
        }

        if ($load->status !== WashLoadStatus::Dried) {
            $load->status = WashLoadStatus::Hold;
        }

        if ($wasDried) {
            return ReviewReason::FailedAfterDrying;
        }

        $machineIsBusy = WashLoad::query()
            ->where('machine_id', $load->machine_id)
            ->whereIn('status', WashLoadStatus::occupying())
            ->whereKeyNot($load->id)
            ->exists();

        return $machineIsBusy ? ReviewReason::FailedAfterCorrection : null;
    }

    private function ensureReason(string $reason): void
    {
        if (blank($reason)) {
            throw new BusinessRuleException('การแก้ไขย้อนหลังต้องใส่เหตุผล');
        }
    }
}
