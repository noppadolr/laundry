<?php

namespace App\Console\Commands;

use App\Concerns\UsernameValidationRules;
use App\Data\UserData;
use App\Enums\UserRole;
use App\Services\UserService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

#[Signature('laundry:create-admin')]
#[Description('สร้างบัญชีผู้ดูแลระบบ โดยถามรหัสผ่านทางหน้าจอ')]
class CreateAdminCommand extends Command
{
    use UsernameValidationRules;

    public function handle(UserService $users): int
    {
        $input = [
            'name' => trim((string) $this->ask('ชื่อ-สกุล')),
            'username' => strtolower(trim((string) $this->ask('ชื่อผู้ใช้'))),
            'password' => (string) $this->secret('รหัสผ่านชั่วคราว'),
            'password_confirmation' => (string) $this->secret('ยืนยันรหัสผ่าน'),
        ];

        $validator = Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'username' => $this->usernameRules(),
            'password' => ['required', 'confirmed', Password::default()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $users->create(new UserData($input['name'], $input['username'], UserRole::Admin), $input['password'], null);
        $this->info("สร้างผู้ดูแลระบบ {$input['username']} แล้ว ระบบจะให้เปลี่ยนรหัสผ่านเมื่อเข้าใช้ครั้งแรก");

        return self::SUCCESS;
    }
}
