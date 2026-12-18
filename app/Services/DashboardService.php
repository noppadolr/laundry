<?php

namespace App\Services;

use App\Data\DashboardMetrics;
use App\Data\DashboardReport;
use App\Enums\SettingKey;
use App\Enums\WashLoadStatus;
use App\Models\DryLoad;
use App\Models\Machine;
use App\Models\ShiftAttendance;
use App\Models\SoiledReceipt;
use App\Models\WashLoad;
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

        $washLoads = $this->finishedWashLoads($from, $to);
        $dryLoads = $this->finishedDryLoads($from, $to);

        $this->addReceipts($days, $from, $to);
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
     */
    private function addReceipts(array $days, string $from, string $to): void
    {
        $receipts = SoiledReceipt::query()->whereBetween('received_at', $this->range($from, $to))->get(['id', 'net_kg', 'received_at']);

        foreach ($receipts as $receipt) {
            $days[$receipt->received_at->toDateString()]->soiledKg += $receipt->net_kg;
        }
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

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function range(string $from, string $to): array
    {
        return [Carbon::parse($from)->startOfDay(), Carbon::parse($to)->endOfDay()];
    }
}
