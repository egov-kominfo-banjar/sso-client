<?php

namespace Banjarkab\SsoClient\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SSOController extends Controller
{
    private string $ssoBaseUrl;
    private ?string $clientId;
    private ?string $clientSecret;

    public function __construct()
    {
        $this->ssoBaseUrl = rtrim(config('sso.base_url'), '/');
        $this->clientId = config('sso.client_id');
        $this->clientSecret = config('sso.client_secret');
    }

    /**
     * Redirect to SSO login page.
     */
    public function redirectToSSO()
    {
        $redirectUri = config('sso.redirect_uri');

        return redirect($this->ssoBaseUrl . '/sso-login?redirect_uri=' . urlencode($redirectUri));
    }

    /**
     * Handle callback from SSO server with token.
     */
    public function handleCallback(Request $request)
    {
        if (!$request->has('sso_token')) {
            Log::error('SSO callback without token');
            return redirect()->route($this->loginRoute())->withErrors([
                'sso' => 'No SSO token received',
            ]);
        }

        $token = $request->input('sso_token');

        try {
            // Verify token with SSO server
            $response = Http::post($this->ssoBaseUrl . '/api/sso-auth/verify-token', [
                'sso_token'     => $token,
                'client_id'     => $this->clientId,
                'client_secret' => $this->clientSecret,
            ]);

            if (!$response->successful()) {
                $error = $response->json();
                Log::error('SSO Token Verification Failed', ['response' => $error]);

                $message = $error['message'] ?? 'Failed to verify SSO token';
                return redirect()->route($this->loginRoute())->withErrors(['sso' => $message]);
            }

            $data = $response->json();

            if (!isset($data['success']) || !$data['success']) {
                Log::error('SSO Token Invalid', ['response' => $data]);
                return redirect()->route($this->loginRoute())->withErrors(['sso' => 'Invalid SSO token']);
            }

            $ssoUser = $data['data'];

            if (!$ssoUser) {
                return redirect()->route($this->loginRoute())->with([
                    'sso_data' => $ssoUser,
                    'message'  => 'Silakan hubungi administrator untuk mendaftarkan akun Anda.',
                ]);
            }

            // Handle admin auto-login
            if (!empty($ssoUser['is_admin'])) {
                $user = $this->resolveAdminUser();

                if ($user) {
                    Auth::login($user, true);
                    Log::info('SSO admin auto-logged in', ['user_id' => $user->id]);
                    return redirect()->route($this->dashboardRoute());
                }

                Log::error('SSO admin login attempted but no local admin found', ['sso_user' => $ssoUser]);
                return redirect()->route($this->loginRoute())->withErrors([
                    'sso' => 'Admin account not found locally',
                ]);
            }

            // Find user based on user type
            $user = $this->resolveUser($ssoUser);

            if (!$user) {
                return redirect()->route($this->loginRoute())->with([
                    'sso_data' => $ssoUser,
                    'message'  => 'Akun tidak terdaftar di dalam sistem. Silakan hubungi administrator.',
                ]);
            }

            // Optionally update local user data from SSO
            $this->syncUserFromSSO($user, $ssoUser);

            Auth::login($user, true);

            return redirect()->route($this->dashboardRoute());

        } catch (\Exception $e) {
            Log::error('SSO Callback Error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            return redirect()->route($this->loginRoute())->withErrors([
                'sso' => 'Terjadi kesalahan saat login dengan SSO',
            ]);
        }
    }

    /**
     * Logout the user and redirect.
     */
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/' . ltrim(config('sso.redirect_after_login', '/'), '/'));
    }

    /**
     * Health check endpoint.
     */
    public function health()
    {
        $enabled = config('sso.enabled', false);

        return response()->json(
            ['status' => $enabled ? 'up' : 'down'],
            $enabled ? 200 : 500
        )->header('Access-Control-Allow-Origin', '*')
         ->header('Access-Control-Allow-Methods', 'GET')
         ->header('Access-Control-Allow-Headers', 'Content-Type');
    }

    // -------------------------------------------------------------------------
    // Private helpers
    // -------------------------------------------------------------------------

    /**
     * Resolve the admin user based on the configured strategy.
     */
    private function resolveAdminUser()
    {
        $userModel = $this->userModel();
        $strategy  = config('sso.admin_strategy', 'first');

        return match ($strategy) {
            'role'  => $userModel::role('admin')->first(),
            'first' => $userModel::first(),
            default => null,
        };
    }

    /**
     * Find a local user matching the SSO user data.
     */
    private function resolveUser(array $ssoUser)
    {
        $userModel = $this->userModel();

        if (isset($ssoUser['user_type'])) {
            return match ($ssoUser['user_type']) {
                'asn'     => $userModel::where('nip', $ssoUser['nip'] ?? '')->first(),
                'public'  => $userModel::where('nik', $ssoUser['nik'] ?? '')->first(),
                'company' => $userModel::where('nib', $ssoUser['nib'] ?? '')->first(),
                default   => $userModel::where('email', $ssoUser['email'] ?? '')->first(),
            };
        }

        // Fallback: try nik first, then email
        if (!empty($ssoUser['identity_key'])) {
            return $userModel::where('nik', $ssoUser['identity_key'])->first();
        }

        if (!empty($ssoUser['email'])) {
            return $userModel::where('email', $ssoUser['email'])->first();
        }

        return null;
    }

    /**
     * Synchronise local user data with SSO profile data.
     */
    private function syncUserFromSSO($user, array $ssoUser): void
    {
        try {
            $dirty = false;

            // Update email if changed
            if (isset($ssoUser['email']) && $user->email !== $ssoUser['email']) {
                $user->email = $ssoUser['email'];
                $dirty = true;
            }

            // Update NIP if present and empty locally
            if (isset($ssoUser['nip']) && empty($user->nip)) {
                $user->nip = $ssoUser['nip'];
                $dirty = true;
            }

            // Update NIK if present and empty locally
            if (isset($ssoUser['nik']) && empty($user->nik)) {
                $user->nik = $ssoUser['nik'];
                $dirty = true;
            }

            // Update name if present and empty locally
            if (isset($ssoUser['name']) && empty($user->name)) {
                $user->name = $ssoUser['name'];
                $dirty = true;
            }

            if ($dirty) {
                $user->save();
            }
        } catch (\Exception $e) {
            Log::error('Error syncing user from SSO', ['error' => $e->getMessage()]);
        }
    }

    /**
     * Get the configured User model class.
     */
    private function userModel(): string
    {
        return config('sso.user_model', \App\Models\User::class);
    }

    /**
     * Get the login route name.
     */
    private function loginRoute(): string
    {
        return config('sso.login_route', 'login');
    }

    /**
     * Get the dashboard route name.
     */
    private function dashboardRoute(): string
    {
        return config('sso.dashboard_route', 'dashboard');
    }
}
