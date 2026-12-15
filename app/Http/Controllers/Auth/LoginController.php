<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {
    }

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $credentials = [
            'email' => mb_strtolower(trim((string) $request->validated('email'))),
            'password' => (string) $request->validated('password'),
        ];

        $user = User::query()->where('email', $credentials['email'])->first();

        if ($user && ! $user->is_active) {
            $this->auditLogService->record(
                $user,
                'login_failed',
                'Percobaan login pada akun nonaktif.',
                User::class,
                $user->id,
                $request->ip(),
            );

            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors([
                    'email' => 'Email atau kata sandi salah.',
                ]);
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            $this->auditLogService->record(
                $user,
                'login_failed',
                sprintf('Percobaan login gagal untuk email %s.', $credentials['email']),
                User::class,
                $user?->id,
                $request->ip(),
            );

            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors([
                    'email' => 'Email atau kata sandi salah.',
                ]);
        }

        $request->session()->regenerate();

        /** @var User $authenticatedUser */
        $authenticatedUser = Auth::user();

        $this->auditLogService->record(
            $authenticatedUser,
            'login_success',
            sprintf('%s (%s) berhasil masuk ke aplikasi.', $authenticatedUser->name, $authenticatedUser->roleLabel()),
            User::class,
            $authenticatedUser->id,
            $request->ip(),
        );

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        /** @var User|null $user */
        $user = $request->user();

        if ($user) {
            $this->auditLogService->record(
                $user,
                'logout',
                sprintf('%s keluar dari aplikasi.', $user->name),
                User::class,
                $user->id,
                $request->ip(),
            );
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Anda telah keluar dari aplikasi.');
    }
}
