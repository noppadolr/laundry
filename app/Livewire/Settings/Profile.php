<?php

namespace App\Livewire\Settings;

use App\Concerns\ProfileValidationRules;
use App\Services\AuditLogger;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Profile settings')]
class Profile extends Component
{
    use ProfileValidationRules;

    public string $name = '';

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $this->name = Auth::user()->name;
    }

    /**
     * Update the profile information for the currently authenticated user.
     */
    public function updateProfileInformation(AuditLogger $audit): void
    {
        $user = Auth::user();

        $user->fill($this->validate(['name' => $this->nameRules()]));
        $audit->save($user, $user, 'user.updated');

        Flux::toast(variant: 'success', text: __('Profile updated.'));
    }
}
