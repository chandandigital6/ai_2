<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AdminUserController extends Controller
{
    private function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user()?->status === 'active' && $request->user()?->hasRole('super_admin', 'web'), 403);
    }

    public function index(Request $request)
    {
        $this->authorizeAdmin($request);
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:100'], 'accountType' => ['nullable', Rule::in(['personal', 'business'])]]);
        $users = User::query()->with('roles:id,name,guard_name')
            ->when($filters['search'] ?? null, function ($q, $search) {
                $q->where(fn ($q) => $q->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%'));
            })
            ->when($filters['accountType'] ?? null, fn ($q, $type) => $q->where('user_type', $type === 'business' ? 'owner' : 'customer'))
            ->latest('id')->paginate(10)->withQueryString();
        return view('users.index', compact('users'));
    }

    public function show(Request $request, User $user)
    {
        $this->authorizeAdmin($request);
        $user->load('roles');
        $permissions = $user->getAllPermissions()->pluck('name')->unique()->values();
        return view('users.show', compact('user', 'permissions'));
    }

    public function create(Request $request)
    {
        $this->authorizeAdmin($request);
        return view('users.form', ['user' => new User]);
    }

    public function edit(Request $request, User $user)
    {
        $this->authorizeAdmin($request);
        return view('users.form', compact('user'));
    }

    private function validated(Request $request, ?User $user = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:12', 'confirmed'],
        ]);
    }

    public function store(Request $request)
    {
        $this->authorizeAdmin($request);
        $data = $this->validated($request);
        $data['password'] = Hash::make($data['password']);
        User::create($data);
        return redirect()->route('users.index')->with('success', 'User created successfully.');
    }

    public function update(Request $request, User $user)
    {
        $this->authorizeAdmin($request);
        $data = $this->validated($request, $user);
        if (empty($data['password'])) {
            unset($data['password']);
        } else {
            $data['password'] = Hash::make($data['password']);
        }
        $user->update($data);
        return redirect()->route('users.show', $user)->with('success', 'User updated successfully.');
    }

    public function destroy(Request $request, User $user)
    {
        $this->authorizeAdmin($request);
        // Preserve the legacy page's account and ownership protections.
        abort_if($user->hasRole('super_admin', 'web') || (int) $user->id === (int) $request->user()->id, 403, 'This account is protected.');
        abort_if($user->ownedBusinesses()->exists(), 422, 'Transfer business ownership before deleting this account.');
        $user->delete();
        return redirect()->route('users.index')->with('success', 'User deleted successfully.');
    }
}
