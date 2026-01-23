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
        return Socialite::driver($provider)
            ->stateless()
            ->redirect();
    }


    public function callback(string $provider)
    {
        $driver = Socialite::driver($provider);

        if (app()->environment('local')) {
            $driver = $driver->stateless()->setHttpClient(
                new Client(['verify' => false])
            );
        }

        $socialUser = $driver->user();


        $email = $socialUser->getEmail();

        $user = User::where('provider', $provider)
            ->where('provider_id', $socialUser->getId())
            ->first();

        if (!$user && $email) {
            $user = User::where('email', $email)->first();
        }

        if (!$user) {
            $user = User::create([
                'name' => $socialUser->getName() ?? 'User',
                'email' => $email ?? Str::uuid() . '@no-email.local',
                'password' => bcrypt(Str::random(32)),
                'provider' => $provider,
                'provider_id' => $socialUser->getId(),
                'avatar' => $socialUser->getAvatar(),
            ]);
        }

        Auth::login($user, true);

        return redirect('/dashboard');
    }
}
