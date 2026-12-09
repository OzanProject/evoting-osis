<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\UserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class UserController extends Controller
{
    /** @var list<int> */
    private const PER_PAGE_OPTIONS = [10, 25, 50, 100];

    public function index(Request $request): View
    {
        Gate::authorize('admin-only');

        $search = trim((string) $request->input('search', ''));
        $roleFilter = (string) $request->input('role', '');
        $perPage = $request->integer('per_page', 25);

        if (! in_array($perPage, self::PER_PAGE_OPTIONS, true)) {
            $perPage = 25;
        }

        $users = User::query()
            ->when(
                $roleFilter !== '' && UserRole::tryFrom($roleFilter) !== null,
                fn ($q) => $q->where('role', $roleFilter),
            )
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderBy('role')
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'roles' => UserRole::cases(),
            'search' => $search,
            'roleFilter' => $roleFilter,
            'perPage' => $perPage,
            'perPageOptions' => self::PER_PAGE_OPTIONS,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('admin-only');

        return view('admin.users.form', [
            'managedUser' => new User(['role' => UserRole::Panitia]),
            'roles' => UserRole::cases(),
        ]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        Gate::authorize('admin-only');

        User::query()->create($request->validated());

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Akun pengelola baru berhasil dibuat.');
    }

    public function edit(User $user): View
    {
        Gate::authorize('admin-only');

        return view('admin.users.form', [
            'managedUser' => $user,
            'roles' => UserRole::cases(),
        ]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        Gate::authorize('admin-only');

        $data = $request->safe()->except(['password']);

        if ($request->filled('password')) {
            $data['password'] = $request->validated('password');
        }

        $user->update($data);

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Akun pengelola berhasil diperbarui.');
    }

    public function destroy(User $user): RedirectResponse
    {
        Gate::authorize('admin-only');

        if ($user->id === auth()->id()) {
            return redirect()
                ->route('admin.users.index')
                ->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $user->delete();

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Akun pengelola berhasil dihapus.');
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        Gate::authorize('admin-only');

        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:users,id'],
        ]);

        $currentUserId = (int) auth()->id();
        $ids = array_values(array_unique(array_map('intval', $validated['ids'])));
        $deletableIds = array_values(array_filter($ids, static fn (int $id): bool => $id !== $currentUserId));
        $skippedSelf = count($ids) - count($deletableIds);

        if (empty($deletableIds)) {
            return redirect()
                ->back()
                ->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $deletedCount = DB::transaction(static fn (): int => User::query()->whereIn('id', $deletableIds)->delete());

        $message = "{$deletedCount} akun pengelola berhasil dihapus.";
        if ($skippedSelf > 0) {
            $message .= ' (Akun Anda sendiri dilewati.)';
        }

        return redirect()->back()->with('success', $message);
    }
}
