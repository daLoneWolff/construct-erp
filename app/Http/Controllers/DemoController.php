<?php

namespace App\Http\Controllers;

use App\Enums\CompanyRole;
use App\Models\Company;
use App\Models\User;
use Database\Seeders\DemoResetSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;

class DemoController extends Controller
{
    /**
     * Log into the fictional seeded demo workspace without a password.
     * Gated to the demo company only.
     */
    public function view(Request $request): RedirectResponse
    {
        abort_unless(config('demo.reset_enabled'), 404);

        $company = Company::query()->where('is_demo', true)->first();
        abort_unless($company !== null, 404);

        $user = null;

        if ($company->owner_user_id !== null) {
            $owner = User::query()->find($company->owner_user_id);

            if ($owner !== null && $owner->companies()->whereKey($company->id)->exists()) {
                $user = $owner;
            }
        }

        if ($user === null) {
            $user = $company->members()
                ->wherePivotIn('role', [CompanyRole::Owner->value, CompanyRole::Admin->value])
                ->orderBy('users.id')
                ->first();
        }

        abort_unless($user instanceof User, 404);

        $updates = [];

        if ($user->current_company_id !== $company->id) {
            $updates['current_company_id'] = $company->id;
        }

        if ($user->email_verified_at === null) {
            $updates['email_verified_at'] = now();
        }

        if ($updates !== []) {
            $user->forceFill($updates)->save();
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Re-run the demo seeder in place. Admin only, gated by config.
     */
    public function reset(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user === null) {
            abort(403);
        }

        abort_unless($user->can('reset-demo'), 403);
        abort_unless(config('demo.reset_enabled'), 403);
        abort_unless($user->currentCompany?->is_demo, 403);

        $email = $user->email;

        Artisan::call('db:seed', [
            '--class' => DemoResetSeeder::class,
            '--force' => true,
        ]);

        // A reset can move the demo rows, including the admin, into a fresh
        // id namespace. Re-login so the session points at the recreated user.
        $resetUser = User::where('email', $email)->first();

        if ($resetUser !== null) {
            Auth::login($resetUser);
        }

        return redirect()->route('dashboard')->with('success', 'Demo data reset successfully.');
    }
}
