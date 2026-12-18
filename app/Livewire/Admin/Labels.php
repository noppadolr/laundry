<?php

namespace App\Livewire\Admin;

use App\Enums\Ability;
use App\Livewire\Concerns\ShowsResult;
use App\Models\Machine;
use App\Models\OrgUnit;
use App\Services\QrCodeService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Title('พิมพ์ QR')]
class Labels extends Component
{
    use ShowsResult;

    #[Url]
    public string $show = 'machines';

    #[Locked]
    public string $subjectType = '';

    #[Locked]
    public ?int $subjectId = null;

    public bool $showRegenerate = false;

    public function boot(): void
    {
        $this->authorize(Ability::ManageSystem->value);
    }

    public function confirmRegenerate(string $type, int $id): void
    {
        $this->subjectType = $type;
        $this->subjectId = $id;
        $this->subject();
        $this->showRegenerate = true;
    }

    public function regenerate(QrCodeService $qrCodes): void
    {
        $subject = $this->subject();
        $qrCodes->regenerate($subject, Auth::user());
        $this->showRegenerate = false;
        $this->showSuccess('ออก QR ใหม่แล้ว', "ป้ายเดิมของ {$subject->name} ใช้ไม่ได้แล้ว กรุณาพิมพ์ป้ายใหม่ไปติดแทน");
    }

    public function render(QrCodeService $qrCodes): View
    {
        $subjects = $this->show === 'units'
            ? OrgUnit::query()->where('is_active', true)->orderBy('code')->get()
            : Machine::query()->orderByDesc('type')->orderBy('code')->get();

        return view('livewire.admin.labels', [
            'labels' => $subjects->toBase()->map(fn (Machine|OrgUnit $subject) => [
                'id' => $subject->id,
                'type' => $subject->getMorphClass(),
                'code' => $subject->code,
                'name' => $subject->name,
                'svg' => $qrCodes->svg($subject),
            ]),
            'hasLocalUrl' => $qrCodes->hasLocalUrl(),
        ]);
    }

    private function subject(): Machine|OrgUnit
    {
        return $this->subjectType === 'machine'
            ? Machine::query()->findOrFail($this->subjectId)
            : OrgUnit::query()->findOrFail($this->subjectId);
    }
}
