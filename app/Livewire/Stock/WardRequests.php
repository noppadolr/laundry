<?php

namespace App\Livewire\Stock;

use App\Enums\Ability;
use App\Livewire\Concerns\HasPerPage;
use App\Livewire\Concerns\ShowsResult;
use App\Models\LinenRequest;
use App\Services\LinenRequestService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('ขอเบิกผ้า')]
class WardRequests extends Component
{
    use HasPerPage, ShowsResult;

    public string $kg = '';

    public string $note = '';

    #[Locked]
    public ?int $requestId = null;

    public string $reason = '';

    public bool $showCancel = false;

    public function boot(): void
    {
        $this->authorize(Ability::RequestLinen->value);
    }

    public function save(LinenRequestService $requests): void
    {
        $this->validate([
            'kg' => ['required', 'numeric', 'gt:0', 'max:2000'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $this->attempt(function () use ($requests) {
            $request = $requests->request((float) $this->kg, $this->note ?: null, Auth::user());
            $this->reset('kg', 'note');
            $this->showSuccess('ส่งใบขอแล้ว', "ขอผ้า {$request->requested_kg} กก. งานซักฟอกจะเห็นใบขอนี้ทันที");
        });
    }

    public function confirmReceipt(int $requestId, LinenRequestService $requests): void
    {
        $this->attempt(function () use ($requestId, $requests) {
            $request = $requests->confirmReceipt($this->ownRequest($requestId), Auth::user());
            $this->showSuccess('ยืนยันรับผ้าแล้ว', "{$request->issued_kg} กก.");
        });
    }

    public function confirmCancel(int $requestId): void
    {
        $this->requestId = $this->ownRequest($requestId)->id;
        $this->reason = '';
        $this->resetValidation();
        $this->showCancel = true;
    }

    public function cancel(LinenRequestService $requests): void
    {
        $this->validate(['reason' => ['required', 'string', 'max:500']]);
        $this->showCancel = false;

        $this->attempt(function () use ($requests) {
            $requests->cancel($this->ownRequest((int) $this->requestId), $this->reason, Auth::user());
            $this->showSuccess('ยกเลิกใบขอแล้ว');
        });
    }

    public function render(): View
    {
        return view('livewire.stock.ward-requests', [
            'orgUnit' => Auth::user()->orgUnit,
            'requests' => LinenRequest::query()
                ->with(['requester', 'issuer', 'receiver'])
                ->where('org_unit_id', Auth::user()->org_unit_id)
                ->latest('requested_at')
                ->latest('id')
                ->paginate($this->perPage),
        ]);
    }

    private function ownRequest(int $requestId): LinenRequest
    {
        return LinenRequest::query()->where('org_unit_id', Auth::user()->org_unit_id)->findOrFail($requestId);
    }
}
