<?php

namespace App\Http\Controllers\Auth;

use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use GuzzleHttp\Client;

class SocialAuthController extends Controller
{
    public function redirect(string $provider)
    {
        // Facebook usually needs stateless in some setups; you can keep it consistent:
        return Socialite::driver($provider)->redirect();
    }

    public function callback(string $provider)
    {
        // If you face "Invalid state" error on local/cookie issues:
        // $socialUser = Socialite::driver($provider)->stateless()->user();

        $socialUser = Socialite::driver($provider)->user();

        $email = $socialUser->getEmail(); // Facebook can be null if permission not granted

        // 1) Try by provider_id
        $user = User::where('provider', $provider)
            ->where('provider_id', $socialUser->getId())
            ->first();

        // 2) If not found, try by email (recommended)
        if (!$user && $email) {
            $user = User::where('email', $email)->first();
        }

        // 3) If still not found, create
        if (!$user) {
            $user = User::create([
                'name' => $socialUser->getName() ?? $socialUser->getNickname() ?? 'User',
                'email' => $email ?? (Str::uuid() . '@no-email.local'),
                'password' => bcrypt(Str::random(32)), // random password
                'provider' => $provider,
                'provider_id' => $socialUser->getId(),
                'avatar' => $socialUser->getAvatar(),
            ]);
        } else {
            // Update provider link (useful if user existed by email)
            $user->update([
                'provider' => $provider,
                'provider_id' => $socialUser->getId(),
                'avatar' => $socialUser->getAvatar(),
            ]);
        }

        Auth::login($user, true);

        return redirect('/dashboard'); // change as needed
    }

}
