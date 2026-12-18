<?php

namespace App\Livewire\Concerns;

use Illuminate\Support\Carbon;
use Livewire\Attributes\Url;

/**
 * Adds an inclusive date range. Invalid or reversed dates fall back to a usable range.
 */
trait HasDateRange
{
    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    protected function ensureDateRange(int $defaultDays): void
    {
        $this->to = $this->validDate($this->to) ?? today()->toDateString();
        $this->from = $this->validDate($this->from)
            ?? Carbon::parse($this->to)->subDays($defaultDays - 1)->toDateString();

        if ($this->from > $this->to) {
            [$this->from, $this->to] = [$this->to, $this->from];
        }
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    protected function dateTimeRange(): array
    {
        return [Carbon::parse($this->from)->startOfDay(), Carbon::parse($this->to)->endOfDay()];
    }

    private function validDate(string $date): ?string
    {
        return Carbon::canBeCreatedFromFormat($date, 'Y-m-d') ? $date : null;
    }
}
