<?php

namespace App\Livewire\Admin;

use App\Concerns\UsernameValidationRules;
use App\Data\UserData;
use App\Enums\Ability;
use App\Enums\UserRole;
use App\Livewire\Concerns\HasPerPage;
use App\Livewire\Concerns\ShowsResult;
use App\Models\OrgUnit;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('ผู้ใช้')]
class Users extends Component
{
    use HasPerPage, ShowsResult, UsernameValidationRules;

    public string $search = '';

    #[Locked]
    public ?int $userId = null;

    public string $name = '';

    public string $username = '';

    public string $role = '';

    public string $orgUnitId = '';

    public string $password = '';

    public bool $showForm = false;

    public bool $showPassword = false;

    public bool $showActivation = false;

    public function boot(): void
    {
        $this->authorize(Ability::ManageSystem->value);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function add(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $userId): void
    {
        $this->openUser($userId);
        $this->showForm = true;
    }

    public function save(UserService $users): void
    {
        $this->username = Str::lower(trim($this->username));
        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => $this->usernameRules($this->userId),
            'role' => ['required', Rule::enum(UserRole::class)],
            'orgUnitId' => [Rule::requiredIf($this->role === UserRole::Ward->value), 'nullable', Rule::exists('org_units', 'id')],
            ...($this->userId === null ? ['password' => ['required', 'string', Password::default()]] : []),
        ]);
        $this->showForm = false;

        $this->attempt(function () use ($users) {
            $data = new UserData($this->name, $this->username, UserRole::from($this->role), $this->orgUnitId === '' ? null : (int) $this->orgUnitId);
            $this->userId === null
                ? $users->create($data, $this->password, Auth::user())
                : $users->update($this->selectedUser(), $data, Auth::user());
            $this->showSuccess('บันทึกผู้ใช้แล้ว', $this->userId === null ? 'ผู้ใช้ต้องเปลี่ยนรหัสผ่านเมื่อเข้าใช้ครั้งแรก' : '');
        });
        $this->password = '';
    }

    public function confirmPasswordReset(int $userId): void
    {
        $this->openUser($userId);
        $this->showPassword = true;
    }

    public function resetUserPassword(UserService $users): void
    {
        $this->validate(['password' => ['required', 'string', Password::default()]]);
        $this->showPassword = false;
        $users->resetPassword($this->selectedUser(), $this->password, Auth::user());
        $this->password = '';
        $this->showSuccess('ตั้งรหัสผ่านชั่วคราวแล้ว', 'ผู้ใช้ถูกออกจากระบบทุกเครื่อง และต้องเปลี่ยนรหัสเมื่อเข้าใช้');
    }

    public function confirmActivation(int $userId): void
    {
        $this->openUser($userId);
        $this->showActivation = true;
    }

    public function toggleActivation(UserService $users): void
    {
        $this->showActivation = false;

        $this->attempt(function () use ($users) {
            $user = $this->selectedUser();
            $user->is_active ? $users->deactivate($user, Auth::user()) : $users->activate($user, Auth::user());
            $this->showSuccess($user->is_active ? 'ปิดใช้งานบัญชีแล้ว' : 'เปิดใช้งานบัญชีแล้ว', $user->name);
        });
    }

    public function render(): View
    {
        return view('livewire.admin.users', [
            'orgUnits' => OrgUnit::query()->orderBy('code')->get(),
            'users' => User::query()
                ->with('orgUnit')
                ->when($this->search !== '', fn ($query) => $query->whereAny(['name', 'username'], 'like', '%'.$this->search.'%'))
                ->orderByDesc('is_active')
                ->orderBy('name')
                ->orderBy('id')
                ->paginate($this->perPage),
            'selected' => $this->userId === null ? null : User::query()->find($this->userId),
        ]);
    }

    private function openUser(int $userId): void
    {
        $this->resetForm();
        $user = User::query()->findOrFail($userId);
        $this->userId = $user->id;
        $this->name = $user->name;
        $this->username = $user->username;
        $this->role = $user->role->value;
        $this->orgUnitId = (string) $user->org_unit_id;
    }

    private function selectedUser(): User
    {
        return User::query()->findOrFail($this->userId);
    }

    private function resetForm(): void
    {
        $this->reset('userId', 'name', 'username', 'role', 'orgUnitId', 'password');
        $this->resetValidation();
    }
}
