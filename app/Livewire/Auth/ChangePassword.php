<?php

namespace App\Livewire\Auth;

use App\Concerns\PasswordValidationRules;
use App\Http\Responses\LoginResponse;
use App\Services\UserService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('เปลี่ยนรหัสผ่าน')]
#[Layout('layouts::auth')]
class ChangePassword extends Component
{
    use PasswordValidationRules;

    public string $password = '';

    public string $password_confirmation = '';

    /**
     * Replace the temporary password, then continue to the page the user came for.
     */
    public function save(UserService $users): void
    {
        $validated = $this->validate(['password' => $this->passwordRules()]);
        $user = Auth::user();

        if (Hash::check($validated['password'], $user->password)) {
            $this->addError('password', 'รหัสผ่านใหม่ต้องไม่ซ้ำกับรหัสผ่านชั่วคราว');

            return;
        }

        $users->changeOwnPassword($user, $validated['password']);

        $this->redirect(LoginResponse::destination($user));
    }
}
