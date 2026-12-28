<?php

namespace App\Services\Auth;

use App\Models\Referral;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RegistrationService
{
    public function register(array $data): User
    {
        return DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
            ]);
            $user->profile()->create(['country_code' => $data['country_code']]);
            $this->addMarketplaceRole($user, $data['account_type']);

            $referrer = empty($data['ref']) ? null : User::where('referral_code', $data['ref'])->first();
            if ($referrer) {
                Referral::create(['referrer_id' => $referrer->id, 'referred_id' => $user->id]);
            }

            return $user;
        });
    }

    /** Only the two marketplace roles can ever be self-assigned. */
    public function addMarketplaceRole(User $user, string $slug): void
    {
        abort_unless(in_array($slug, User::MARKETPLACE_ROLES, true), 403);

        $user->assignRole($slug);
    }
}
