<?php

namespace App\Services;

use App\Data\UserData;
use App\Enums\UserRole;
use App\Exceptions\BusinessRuleException;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UserService
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * Create an account. The owner must replace the given password at first login.
     */
    public function create(UserData $data, string $temporaryPassword, ?User $actor): User
    {
        return DB::transaction(function () use ($data, $temporaryPassword, $actor) {
            $user = new User([
                'name' => $data->name,
                'username' => Str::lower($data->username),
                'role' => $data->role,
                'org_unit_id' => $this->orgUnitId($data),
                'is_active' => true,
                'must_change_password' => true,
                'password' => $temporaryPassword,
            ]);
            $this->audit->save($actor, $user, 'user.created');

            return $user;
        });
    }

    public function update(User $user, UserData $data, User $actor): User
    {
        return DB::transaction(function () use ($user, $data, $actor) {
            $user = $this->lockWithAdmins($user);

            if ($data->role !== UserRole::Admin) {
                $this->ensureNotLastAdmin($user);
            }

            $user->fill([
                'name' => $data->name,
                'username' => Str::lower($data->username),
                'role' => $data->role,
                'org_unit_id' => $this->orgUnitId($data),
            ]);
            $this->audit->save($actor, $user, 'user.updated');

            return $user;
        });
    }

    /**
     * Deactivate an account and end all of its sessions. The record stays for the history.
     */
    public function deactivate(User $user, User $actor): User
    {
        return DB::transaction(function () use ($user, $actor) {
            $user = $this->lockWithAdmins($user);
            $this->ensureNotLastAdmin($user);

            $user->is_active = false;
            $this->audit->save($actor, $user, 'user.deactivated');
            $this->endSessions($user);

            return $user;
        });
    }

    public function activate(User $user, User $actor): User
    {
        return DB::transaction(function () use ($user, $actor) {
            $user = User::query()->lockForUpdate()->findOrFail($user->id);
            $user->is_active = true;
            $this->audit->save($actor, $user, 'user.activated');

            return $user;
        });
    }

    public function resetPassword(User $user, string $temporaryPassword, User $actor): void
    {
        DB::transaction(function () use ($user, $temporaryPassword, $actor) {
            $user = User::query()->lockForUpdate()->findOrFail($user->id);
            $user->forceFill(['password' => $temporaryPassword, 'must_change_password' => true])->save();
            $this->audit->record($actor, $user, 'user.password-reset');
            $this->endSessions($user);
        });
    }

    public function changeOwnPassword(User $user, string $password): void
    {
        DB::transaction(function () use ($user, $password) {
            $user->forceFill(['password' => $password, 'must_change_password' => false])->save();
            $this->audit->record($user, $user, 'user.password-changed');
        });
    }

    /**
     * Only a ward account belongs to a ward, and it cannot do without one.
     */
    private function orgUnitId(UserData $data): ?int
    {
        if ($data->role !== UserRole::Ward) {
            return null;
        }

        return $data->orgUnitId ?? throw new BusinessRuleException('บัญชีหอผู้ป่วยต้องระบุหอผู้ป่วย');
    }

    /**
     * Lock every active admin together with the user, so two admins cannot demote each other at once.
     */
    private function lockWithAdmins(User $user): User
    {
        return User::query()
            ->where(fn ($query) => $query->where('role', UserRole::Admin)->where('is_active', true))
            ->orWhere('id', $user->id)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->firstOrFail('id', $user->id);
    }

    private function ensureNotLastAdmin(User $user): void
    {
        if ($user->role !== UserRole::Admin || ! $user->is_active) {
            return;
        }

        $hasAnotherAdmin = User::query()
            ->where('role', UserRole::Admin)
            ->where('is_active', true)
            ->whereKeyNot($user->id)
            ->exists();

        if (! $hasAnotherAdmin) {
            throw new BusinessRuleException('ต้องมีผู้ดูแลระบบที่ใช้งานได้อย่างน้อย 1 คน จึงปิดหรือเปลี่ยนบทบาทของคนสุดท้ายไม่ได้');
        }
    }

    private function endSessions(User $user): void
    {
        $user->forceFill(['remember_token' => Str::random(60)])->save();

        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))
                ->table(config('session.table'))
                ->where('user_id', $user->id)
                ->delete();
        }
    }
}
