<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use PragmaRX\Google2FA\Google2FA;

/** First login of a client: new password, authenticator app, and the 6-digit check on every later login. */
class ClientSecurityController extends Controller
{
    public function show(Request $request, Google2FA $google2fa)
    {
        $user = $request->user();

        $secret = null;
        $qr = null;

        if (! $user->must_change_password && ! $user->hasTwoFactor()) {
            $secret = $request->session()->get('pending_two_factor_secret');
            if (! $secret) {
                $secret = $google2fa->generateSecretKey();
                $request->session()->put('pending_two_factor_secret', $secret);
            }

            $uri = $google2fa->getQRCodeUrl(config('app.name', 'SoftProjects'), $user->email, $secret);
            $qr = (new Writer(new ImageRenderer(new RendererStyle(200, 1), new SvgImageBackEnd)))->writeString($uri);
        }

        return view('client-security.setup', ['user' => $user, 'secret' => $secret, 'qr' => $qr]);
    }

    public function password(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:current_password', Password::min(12)->letters()->mixedCase()->numbers()],
        ]);

        $user->forceFill([
            'password' => Hash::make($data['password']),
            'must_change_password' => false,
        ])->save();

        // Other devices signed in with the old password are signed out.
        Auth::logoutOtherDevices($data['password']);

        ActivityLog::create(['user_id' => $user->id, 'action' => 'client_password_changed', 'description' => "Client login {$user->email} set a new password"]);

        return redirect()->route('client.security')->with('status', 'Password changed. Now bind your authenticator app.');
    }

    public function enable(Request $request, Google2FA $google2fa)
    {
        $user = $request->user();
        abort_if($user->must_change_password || $user->hasTwoFactor(), 403);

        $secret = $request->session()->get('pending_two_factor_secret');
        $request->validate(['code' => ['required', 'digits:6']]);

        if (! $secret || ! $google2fa->verifyKey($secret, $request->input('code'), 1)) {
            return back()->withErrors(['code' => 'The code is not correct. Check the time on your phone and try again.']);
        }

        $user->forceFill(['two_factor_secret' => $secret, 'two_factor_confirmed_at' => now()])->save();
        $request->session()->forget('pending_two_factor_secret');
        $request->session()->put('two_factor_user', $user->id);

        ActivityLog::create(['user_id' => $user->id, 'action' => 'client_two_factor_enabled', 'description' => "Client login {$user->email} bound an authenticator app"]);

        return redirect()->route('client.dashboard');
    }

    public function challenge()
    {
        return view('client-security.challenge');
    }

    public function verify(Request $request, Google2FA $google2fa)
    {
        $user = $request->user();
        $request->validate(['code' => ['required', 'digits:6']]);

        if (! $user->hasTwoFactor() || ! $google2fa->verifyKey($user->two_factor_secret, $request->input('code'), 1)) {
            ActivityLog::create(['user_id' => $user->id, 'action' => 'client_two_factor_failed', 'description' => "Wrong authenticator code for client login {$user->email} from {$request->ip()}"]);

            return back()->withErrors(['code' => 'The code is not correct.']);
        }

        $request->session()->regenerate();
        $request->session()->put('two_factor_user', $user->id);

        return redirect()->intended(route('client.dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('portal.login');
    }
}
