<?php

namespace App\Services;

use App\Data\DashboardMetrics;
use App\Data\DashboardReport;
use App\Data\LinenTrend;
use App\Data\MachineAvailability;
use App\Enums\LinenType;
use App\Enums\MachineStatus;
use App\Enums\MachineType;
use App\Enums\SettingKey;
use App\Enums\WashLoadStatus;
use App\Models\DryLoad;
use App\Models\Machine;
use App\Models\OrgUnit;
use App\Models\ShiftAttendance;
use App\Models\SoiledReceipt;
use App\Models\WashLoad;
use App\Support\ThaiDate;
use Carbon\CarbonPeriod;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Receipts count on the day they were received. Wash and dry loads count on the day they ended.
 */
class DashboardService
{
    public function __construct(private SettingService $settings) {}

    public function report(string $from, string $to): DashboardReport
    {
        $days = [];

        foreach (CarbonPeriod::create($from, $to) as $day) {
            $days[$day->toDateString()] = new DashboardMetrics;
        }

        $receipts = $this->receipts($from, $to);
        $washLoads = $this->finishedWashLoads($from, $to);
        $dryLoads = $this->finishedDryLoads($from, $to);

        $this->addReceipts($days, $receipts);
        $this->addWashLoads($days, $washLoads);
        $this->addDryLoads($days, $dryLoads);
        $this->addAttendances($days, $from, $to);

        $total = new DashboardMetrics;

        foreach ($days as $metrics) {
            $metrics->soiledDays = $metrics->soiledKg > 0 ? 1 : 0;
            $metrics->dryDays = $metrics->dryKg > 0 ? 1 : 0;
            $total->add($metrics);
        }

        return new DashboardReport(
            $total,
            $days,
            array_keys(array_filter($days, fn (DashboardMetrics $day) => $day->hasLinen() && $day->hours <= 0)),
            $this->machineFigures($washLoads, $dryLoads),
            SoiledReceipt::query()->where('needs_review', true)->count()
                + WashLoad::query()->where('needs_review', true)->count()
                + DryLoad::query()->where('needs_review', true)->count(),
            $this->linenTrend($days),
            $this->orgUnitFigures($receipts),
            $this->machineAvailability(MachineType::Washer),
            $this->machineAvailability(MachineType::Dryer),
        );
    }

    /**
     * Target productivity in kilograms per person-hour on a date.
     */
    public function targetOn(string $date): float
    {
        $hours = $this->settings->valueOn(SettingKey::ProductiveHoursPerDay, $date);

        return $hours > 0 ? $this->settings->valueOn(SettingKey::TargetKgPerPersonDay, $date) / $hours : 0;
    }

    /**
     * @return Collection<int, SoiledReceipt>
     */
    private function receipts(string $from, string $to): Collection
    {
        return SoiledReceipt::query()
            ->whereBetween('received_at', $this->range($from, $to))
            ->get(['id', 'org_unit_id', 'linen_type', 'net_kg', 'received_at'])
            ->toBase();
    }

    /**
     * @return Collection<int, WashLoad>
     */
    private function finishedWashLoads(string $from, string $to): Collection
    {
        return WashLoad::query()
            ->whereNotIn('status', [WashLoadStatus::Running, WashLoadStatus::Cancelled])
            ->whereBetween('ended_at', $this->range($from, $to))
            ->get()
            ->toBase();
    }

    /**
     * @return Collection<int, DryLoad>
     */
    private function finishedDryLoads(string $from, string $to): Collection
    {
        return DryLoad::query()
            ->whereNull('cancelled_at')
            ->whereBetween('ended_at', $this->range($from, $to))
            ->get()
            ->toBase();
    }

    /**
     * @param  array<string, DashboardMetrics>  $days
     * @param  Collection<int, SoiledReceipt>  $receipts
     */
    private function addReceipts(array $days, Collection $receipts): void
    {
        foreach ($receipts as $receipt) {
            $day = $days[$receipt->received_at->toDateString()];
            $day->soiledKg += $receipt->net_kg;

            match ($receipt->linen_type) {
                LinenType::General => $day->generalKg += $receipt->net_kg,
                LinenType::Infectious => $day->infectiousKg += $receipt->net_kg,
            };
        }
    }

    /**
     * Show days up to a month, weeks up to half a year and months beyond that. Days that have not come yet are left out.
     *
     * @param  array<string, DashboardMetrics>  $days
     */
    private function linenTrend(array $days): LinenTrend
    {
        $interval = match (true) {
            count($days) <= 31 => 'day',
            count($days) <= 183 => 'week',
            default => 'month',
        };
        $groups = collect($days)
            ->filter(fn (DashboardMetrics $day, string $date) => $date <= today()->toDateString())
            ->groupBy(fn (DashboardMetrics $day, string $date) => match ($interval) {
                'day' => $date,
                'week' => Carbon::parse($date)->startOfWeek(Carbon::MONDAY)->toDateString(),
                'month' => substr($date, 0, 7),
            }, preserveKeys: true);

        return new LinenTrend($interval, $groups->map(function (Collection $group) use ($interval) {
            $first = (string) $group->keys()->first();
            $last = (string) $group->keys()->last();

            return [
                'label' => $interval === 'month' ? ThaiDate::shortMonth($first) : Carbon::parse($first)->format('j/n'),
                'period' => $first === $last ? ThaiDate::date($first) : ThaiDate::date($first).' – '.ThaiDate::date($last),
                'general' => $group->sum('generalKg') / $group->count(),
                'infectious' => $group->sum('infectiousKg') / $group->count(),
            ];
        })->values()->all());
    }

    /**
     * @param  Collection<int, SoiledReceipt>  $receipts
     * @return array<int, array{code: string, name: string, general: float, infectious: float, total: float, share: float|null}>
     */
    private function orgUnitFigures(Collection $receipts): array
    {
        $orgUnits = OrgUnit::query()->whereKey($receipts->pluck('org_unit_id')->unique())->get()->keyBy('id');
        $allKg = (float) $receipts->sum('net_kg');

        return $receipts->groupBy('org_unit_id')->map(function (Collection $unitReceipts, int $orgUnitId) use ($orgUnits, $allKg) {
            $total = (float) $unitReceipts->sum('net_kg');

            return [
                'code' => $orgUnits[$orgUnitId]->code,
                'name' => $orgUnits[$orgUnitId]->name,
                'general' => (float) $unitReceipts->where('linen_type', LinenType::General)->sum('net_kg'),
                'infectious' => (float) $unitReceipts->where('linen_type', LinenType::Infectious)->sum('net_kg'),
                'total' => $total,
                'share' => DashboardMetrics::divide($total, $allKg),
            ];
        })->sortBy([['total', 'desc'], ['code', 'asc']])->values()->all();
    }

    /**
     * @param  array<string, DashboardMetrics>  $days
     * @param  Collection<int, WashLoad>  $washLoads
     */
    private function addWashLoads(array $days, Collection $washLoads): void
    {
        foreach ($washLoads as $load) {
            if ($load->ended_at === null) {
                continue;
            }

            $day = $days[$load->ended_at->toDateString()];
            $day->finishedWashes++;
            $day->passedWashes += $load->meetsCriteria() ? 1 : 0;
            $day->defaultWeightWashes += $load->load_is_default ? 1 : 0;
            $day->washKg += $load->load_kg;
            $day->rewashKg += $load->rewash_of_id !== null ? $load->load_kg : 0;
            $day->washMinutes += $load->started_at->diffInMinutes($load->ended_at);
        }
    }

    /**
     * Each dry load is counted once, however many wash loads it came from.
     *
     * @param  array<string, DashboardMetrics>  $days
     * @param  Collection<int, DryLoad>  $dryLoads
     */
    private function addDryLoads(array $days, Collection $dryLoads): void
    {
        foreach ($dryLoads as $load) {
            if ($load->ended_at === null) {
                continue;
            }

            $date = $load->ended_at->toDateString();
            $days[$date]->finishedDries++;
            $days[$date]->dryKg += (float) $load->dry_kg;
            $days[$date]->dryMinutes += $load->started_at->diffInMinutes($load->ended_at);
            $days[$date]->dryMinutesLimit += $this->settings->valueOn(SettingKey::DryMinutesAlert, $date);
        }
    }

    /**
     * @param  array<string, DashboardMetrics>  $days
     */
    private function addAttendances(array $days, string $from, string $to): void
    {
        $attendances = ShiftAttendance::query()->whereDate('work_date', '>=', $from)->whereDate('work_date', '<=', $to)->get();

        foreach ($attendances as $attendance) {
            $date = $attendance->work_date->toDateString();
            $hours = $attendance->regular_hours + $attendance->ot_hours;
            $days[$date]->hours += $hours;
            $days[$date]->targetKg += $hours * $this->targetOn($date);
        }
    }

    /**
     * @param  Collection<int, WashLoad>  $washLoads
     * @param  Collection<int, DryLoad>  $dryLoads
     * @return array<int, array{code: string, name: string, type: string, loads: int, average_kg: float|null, capacity_pct: float|null}>
     */
    private function machineFigures(Collection $washLoads, Collection $dryLoads): array
    {
        $weights = [];

        foreach ($washLoads as $load) {
            $weights[$load->machine_id][] = $load->load_kg;
        }

        foreach ($dryLoads as $load) {
            $weights[$load->machine_id][] = (float) $load->dry_kg;
        }

        return Machine::query()->orderByDesc('type')->orderBy('code')->get()->map(function (Machine $machine) use ($weights) {
            $machineWeights = $weights[$machine->id] ?? [];
            $average = DashboardMetrics::divide(array_sum($machineWeights), count($machineWeights));

            return [
                'code' => $machine->code,
                'name' => $machine->name,
                'type' => $machine->type->label(),
                'loads' => count($machineWeights),
                'average_kg' => $average,
                'capacity_pct' => $average === null ? null : DashboardMetrics::divide($average, $machine->capacity_kg),
            ];
        })->values()->all();
    }

    private function machineAvailability(MachineType $type): MachineAvailability
    {
        return new MachineAvailability(
            Machine::query()->where('type', $type)->where('status', MachineStatus::Active)->count(),
            Machine::query()->where('type', $type)->where('status', MachineStatus::Down)->count(),
        );
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function range(string $from, string $to): array
    {
        return [Carbon::parse($from)->startOfDay(), Carbon::parse($to)->endOfDay()];
    }
}
