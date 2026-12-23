<?php

namespace App\Livewire\Stock;

use App\Enums\Ability;
use App\Enums\LinenRequestStatus;
use App\Enums\Zone;
use App\Livewire\Concerns\HasPerPage;
use App\Livewire\Concerns\ShowsResult;
use App\Models\LinenRequest;
use App\Services\AttendanceService;
use App\Services\LinenRequestService;
use App\Services\StockService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('จ่ายผ้า')]
class IssueLinen extends Component
{
    use HasPerPage, ShowsResult;

    #[Locked]
    public ?int $requestId = null;

    public string $kg = '';

    public string $reason = '';

    public bool $showIssue = false;

    public bool $showCancel = false;

    public function boot(): void
    {
        $this->authorize(Ability::RecordStock->value);
    }

    public function open(int $requestId): void
    {
        $this->select($requestId);
        $this->showIssue = true;
    }

    public function issue(LinenRequestService $requests): void
    {
        $this->validate(['kg' => ['required', 'numeric', 'gt:0', 'max:2000']]);
        $this->showIssue = false;

        $this->attempt(function () use ($requests) {
            $request = $requests->issue($this->selected(), (float) $this->kg, Auth::user());
            $this->showSuccess('จ่ายผ้าแล้ว', "{$request->orgUnit->name} {$request->issued_kg} กก.");
        });
    }

    public function confirmCancel(int $requestId): void
    {
        $this->select($requestId);
        $this->showCancel = true;
    }

    public function cancel(LinenRequestService $requests): void
    {
        $this->validate(['reason' => ['required', 'string', 'max:500']]);
        $this->showCancel = false;

        $this->attempt(function () use ($requests) {
            $requests->cancel($this->selected(), $this->reason, Auth::user());
            $this->showSuccess('ยกเลิกใบขอแล้ว');
        });
    }

    public function render(StockService $stock, AttendanceService $attendance): View
    {
        return view('livewire.stock.issue-linen', [
            'balance' => $stock->balance(),
            'zoneIssue' => $attendance->zoneIssue(Auth::user(), Zone::Clean),
            'pending' => LinenRequest::query()
                ->with(['orgUnit', 'requester'])
                ->where('status', LinenRequestStatus::Pending)
                ->oldest('requested_at')
                ->oldest('id')
                ->get(),
            'issued' => LinenRequest::query()
                ->with(['orgUnit', 'issuer', 'receiver'])
                ->whereNotNull('issued_at')
                ->latest('issued_at')
                ->latest('id')
                ->paginate($this->perPage),
            'selected' => $this->requestId === null ? null : LinenRequest::query()->with('orgUnit')->find($this->requestId),
        ]);
    }

    private function select(int $requestId): void
    {
        $this->reset('kg', 'reason');
        $this->resetValidation();
        $this->requestId = LinenRequest::query()->findOrFail($requestId)->id;
    }

    private function selected(): LinenRequest
    {
        return LinenRequest::query()->findOrFail($this->requestId);
    }
}
