<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\User\StoreUserRequest;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {
    }

    public function index(): View
    {
        $users = User::query()
            ->withCount('stockTransactions')
            ->orderByRaw("CASE WHEN role = 'owner' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get();

        return view('users.index', compact('users'));
    }

    public function create(): View
    {
        return view('users.create');
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $newUser = new User([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);
        $newUser->role = $validated['role'];
        $newUser->is_active = true;
        $newUser->email_verified_at = now();
        $newUser->save();

        /** @var User $actor */
        $actor = $request->user();
        $this->auditLogService->record(
            $actor,
            'user_created',
            sprintf('Menambahkan akun %s (%s) sebagai %s.', $newUser->name, $newUser->email, $newUser->roleLabel()),
            User::class,
            $newUser->id,
        );

        return redirect()
            ->route('users.index')
            ->with('status', sprintf('Akun %s (%s) berhasil dibuat.', $newUser->name, $newUser->roleLabel()));
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        if ($actor->id === $user->id) {
            return redirect()
                ->route('users.index')
                ->withErrors(['user' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.']);
        }

        $user->is_active = ! $user->is_active;
        $user->save();

        $this->auditLogService->record(
            $actor,
            'user_toggled',
            sprintf('%s akun %s (%s).', $user->is_active ? 'Mengaktifkan' : 'Menonaktifkan', $user->name, $user->email),
            User::class,
            $user->id,
        );

        return redirect()
            ->route('users.index')
            ->with('status', sprintf(
                'Akun %s berhasil %s.',
                $user->name,
                $user->is_active ? 'diaktifkan' : 'dinonaktifkan',
            ));
    }
}
