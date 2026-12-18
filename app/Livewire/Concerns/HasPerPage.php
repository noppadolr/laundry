<?php

namespace App\Livewire\Concerns;

use Livewire\WithPagination;

/**
 * Adds pagination with a page size that the user can choose.
 */
trait HasPerPage
{
    use WithPagination;

    public const PER_PAGE_OPTIONS = [10, 25, 50, 100];

    public int $perPage = 25;

    public function updatedPerPage(): void
    {
        if (! in_array($this->perPage, self::PER_PAGE_OPTIONS, true)) {
            $this->perPage = 25;
        }

        $this->resetPage();
    }
}
