<?php

namespace App\Services;

use App\Data\StockSummary;
use App\Enums\DisposalReason;
use App\Enums\SettingKey;
use App\Enums\StockMovementType;
use App\Exceptions\BusinessRuleException;
use App\Models\DryLoad;
use App\Models\LinenRequest;
use App\Models\LinenStock;
use App\Models\OrgUnit;
use App\Models\StockMovement;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * The stock of clean linen, in kilograms.
 *
 * The balance may become negative: linen that is really there can be issued even when the records lag behind, and a count
 * puts the balance right. The stock row is always the last lock taken, after machines, loads and requests.
 */
class StockService
{
    public function __construct(private SettingService $settings) {}

    public function balance(): float
    {
        return LinenStock::query()->firstOrFail()->balance_kg;
    }

    /**
     * The value of the current stock in baht, or null when no cost has been set.
     */
    public function value(): ?float
    {
        $cost = $this->costOn(today()->toDateString());

        return $cost === null ? null : max(0, $this->balance()) * $cost;
    }

    public function receiveDried(DryLoad $dryLoad, User $actor): void
    {
        $this->move(StockMovementType::Dried, (float) $dryLoad->dry_kg, $actor, ['dry_load_id' => $dryLoad->id]);
    }

    /**
     * Follow a corrected dry weight. Loads from before the stock existed, and loads that a later count already covers,
     * leave the balance unchanged.
     */
    public function correctDried(DryLoad $dryLoad, float $differenceKg, string $reason, User $actor): void
    {
        if (round($differenceKg, 2) === 0.0) {
            return;
        }

        DB::transaction(function () use ($dryLoad, $differenceKg, $reason, $actor) {
            $this->lockStock();
            $received = StockMovement::query()
                ->where('dry_load_id', $dryLoad->id)
                ->where('type', StockMovementType::Dried)
                ->lockForUpdate()
                ->first();

            if ($received === null) {
                return;
            }

            $isCovered = StockMovement::query()
                ->where('type', StockMovementType::Count)
                ->where('id', '>', $received->id)
                ->lockForUpdate()
                ->exists();

            if (! $isCovered) {
                $this->move(StockMovementType::DriedCorrection, $differenceKg, $actor, [
                    'dry_load_id' => $dryLoad->id,
                    'note' => $reason,
                ]);
            }
        });
    }

    public function purchase(float $kg, ?float $totalCost, ?string $note, User $actor): StockMovement
    {
        if ($totalCost !== null && $totalCost < 0) {
            throw new BusinessRuleException('ราคารวมต้องไม่ติดลบ');
        }

        return $this->move(StockMovementType::Purchase, self::positiveKg($kg), $actor, [
            'total_cost' => $totalCost,
            'note' => $note,
        ]);
    }

    public function dispose(float $kg, DisposalReason $reason, ?string $note, User $actor): StockMovement
    {
        if ($reason === DisposalReason::Other && blank($note)) {
            throw new BusinessRuleException('กรุณาระบุรายละเอียดของเหตุผลอื่น ๆ');
        }

        return $this->move(StockMovementType::Disposal, -self::positiveKg($kg), $actor, [
            'disposal_reason' => $reason,
            'note' => $note,
        ]);
    }

    /**
     * Set the balance to the counted weight. A difference needs a reason.
     */
    public function count(float $countedKg, ?string $reason, User $actor): StockMovement
    {
        if ($countedKg < 0) {
            throw new BusinessRuleException('น้ำหนักที่นับได้ต้องไม่ติดลบ');
        }

        return DB::transaction(function () use ($countedKg, $reason, $actor) {
            $difference = round($countedKg - $this->lockStock()->balance_kg, 2);

            if ($difference !== 0.0 && blank($reason)) {
                throw new BusinessRuleException('ยอดที่นับได้ต่างจากระบบ '.number_format($difference, 2).' กก. กรุณาใส่เหตุผล');
            }

            return $this->move(StockMovementType::Count, $difference, $actor, ['note' => $reason]);
        });
    }

    public function issue(LinenRequest $request, User $actor): StockMovement
    {
        return $this->move(StockMovementType::Issue, -(float) $request->issued_kg, $actor, ['linen_request_id' => $request->id]);
    }

    public function summary(CarbonInterface $from, CarbonInterface $to): StockSummary
    {
        $kg = StockMovement::query()
            ->whereBetween('recorded_at', [$from, $to])
            ->groupBy('type')
            ->selectRaw('type, sum(kg) as total')
            ->toBase()
            ->pluck('total', 'type');
        $total = fn (StockMovementType $type): float => (float) ($kg[$type->value] ?? 0);

        $purchaseCost = StockMovement::query()
            ->whereBetween('recorded_at', [$from, $to])
            ->where('type', StockMovementType::Purchase)
            ->sum('total_cost');

        return new StockSummary(
            driedKg: $total(StockMovementType::Dried) + $total(StockMovementType::DriedCorrection),
            purchasedKg: $total(StockMovementType::Purchase),
            issuedKg: abs($total(StockMovementType::Issue)),
            disposedKg: abs($total(StockMovementType::Disposal)),
            countDifferenceKg: $total(StockMovementType::Count),
            purchaseCost: (float) $purchaseCost > 0 ? (float) $purchaseCost : null,
            disposalCost: $this->disposalCost($from, $to),
            orgUnits: $this->issuedByOrgUnit($from, $to),
        );
    }

    public static function positiveKg(float $kg): float
    {
        $kg = round($kg, 2);

        if ($kg <= 0) {
            throw new BusinessRuleException('น้ำหนักผ้าต้องมากกว่า 0');
        }

        return $kg;
    }

    /**
     * Disposed linen at the cost of its day, or null when any of those days has no known cost.
     */
    private function disposalCost(CarbonInterface $from, CarbonInterface $to): ?float
    {
        $total = 0.0;

        $disposals = StockMovement::query()
            ->whereBetween('recorded_at', [$from, $to])
            ->where('type', StockMovementType::Disposal)
            ->get(['id', 'kg', 'recorded_at']);

        foreach ($disposals as $disposal) {
            $cost = $this->costOn($disposal->recorded_at->toDateString());

            if ($cost === null) {
                return null;
            }

            $total += abs($disposal->kg) * $cost;
        }

        return $total;
    }

    /**
     * @return array<int, array{id: int, code: string, name: string, par: float|null, issued: float, dailyAverage: float, ofPar: float|null}>
     */
    private function issuedByOrgUnit(CarbonInterface $from, CarbonInterface $to): array
    {
        $issued = LinenRequest::query()
            ->whereBetween('issued_at', [$from, $to])
            ->groupBy('org_unit_id')
            ->selectRaw('org_unit_id, sum(issued_kg) as total')
            ->toBase()
            ->pluck('total', 'org_unit_id');
        $days = (int) $from->copy()->startOfDay()->diffInDays($to->copy()->startOfDay()) + 1;

        return OrgUnit::query()
            ->where(fn ($query) => $query->where('is_active', true)->orWhereIn('id', $issued->keys()))
            ->orderBy('code')
            ->get()
            ->map(function (OrgUnit $unit) use ($issued, $days) {
                $total = (float) ($issued[$unit->id] ?? 0);

                return [
                    'id' => $unit->id,
                    'code' => $unit->code,
                    'name' => $unit->name,
                    'par' => $unit->par_kg,
                    'issued' => $total,
                    'dailyAverage' => $total / $days,
                    'ofPar' => $unit->par_kg ? $total / $days / $unit->par_kg : null,
                ];
            })
            ->all();
    }

    private function costOn(string $date): ?float
    {
        $cost = $this->settings->valueOn(SettingKey::LinenCostPerKg, $date);

        return $cost > 0 ? $cost : null;
    }

    /**
     * @param  array<string, mixed>  $details
     */
    private function move(StockMovementType $type, float $kg, User $actor, array $details = []): StockMovement
    {
        return DB::transaction(function () use ($type, $kg, $actor, $details) {
            $stock = $this->lockStock();
            $stock->update(['balance_kg' => round($stock->balance_kg + $kg, 2)]);

            return StockMovement::query()->create([
                ...$details,
                'type' => $type,
                'kg' => round($kg, 2),
                'balance_kg' => $stock->balance_kg,
                'recorded_at' => now(),
                'recorded_by' => $actor->id,
            ]);
        });
    }

    private function lockStock(): LinenStock
    {
        return LinenStock::query()->lockForUpdate()->firstOrFail();
    }
}
