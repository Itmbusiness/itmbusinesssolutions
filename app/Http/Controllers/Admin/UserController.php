<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Sql;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        return view('pages.admin.users', [
            'users' => User::query()
                ->when($request->filled('q'), function ($query) use ($request) {
                    $term = Sql::likePattern($request->string('q')->toString());
                    $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('email', 'like', $term));
                })
                ->withCount('leads')
                ->orderBy('name')
                ->paginate(30)
                ->withQueryString(),
            'roles' => UserRole::cases(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', Rule::enum(UserRole::class)],
        ]);

        $nextRole = UserRole::from($validated['role']);

        DB::transaction(function () use ($user, $nextRole): void {
            $record = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            // Never let the last administrator demote themselves out of the admin.
            if ($record->isAdmin() && $nextRole !== UserRole::Admin) {
                $remaining = User::where('role', UserRole::Admin)
                    ->whereKeyNot($record->getKey())
                    ->lockForUpdate()
                    ->count();

                if ($remaining === 0) {
                    throw ValidationException::withMessages([
                        'role' => 'There must be at least one administrator.',
                    ]);
                }
            }

            $record->role = $nextRole;
            $record->save();
        }, 3);

        $user->refresh();

        return back()->with('status', "{$user->name} is now a {$user->role->label()}.");
    }
}
