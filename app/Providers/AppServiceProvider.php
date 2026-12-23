<?php

namespace App\Providers;

use App\Enums\Ability;
use App\Models\DryLoad;
use App\Models\LinenRequest;
use App\Models\Machine;
use App\Models\OrgUnit;
use App\Models\Setting;
use App\Models\Shift;
use App\Models\ShiftAttendance;
use App\Models\SoiledReceipt;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\WashLoad;
use App\Models\WashProgram;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureAbilities();
        $this->configureMorphMap();
    }

    /**
     * Store short names instead of class names in polymorphic columns.
     */
    protected function configureMorphMap(): void
    {
        Relation::enforceMorphMap([
            'user' => User::class,
            'org_unit' => OrgUnit::class,
            'machine' => Machine::class,
            'wash_program' => WashProgram::class,
            'shift' => Shift::class,
            'setting' => Setting::class,
            'shift_attendance' => ShiftAttendance::class,
            'soiled_receipt' => SoiledReceipt::class,
            'wash_load' => WashLoad::class,
            'dry_load' => DryLoad::class,
            'linen_request' => LinenRequest::class,
            'stock_movement' => StockMovement::class,
        ]);
    }

    /**
     * Register the permission matrix as gates.
     */
    protected function configureAbilities(): void
    {
        foreach (Ability::cases() as $ability) {
            Gate::define($ability->value, fn (User $user): bool => $user->is_active && $ability->isGrantedTo($user->role));
        }
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Model::shouldBeStrict(! app()->isProduction());

        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
