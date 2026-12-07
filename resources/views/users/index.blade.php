<x-layouts::app :title="__('Users')">
    <div class="space-y-6 p-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold">Users</h1>
                <p class="text-sm text-zinc-500">Manage user accounts and view their access.</p>
            </div>
            <a href="{{ route('users.create', [], false) }}" class="rounded-xl bg-blue-700 px-4 py-2 text-white">Add
                User</a>
        </div>
        @if (session('success'))
            <p role="status" class="rounded-xl bg-green-100 p-4 text-green-800">{{ session('success') }}</p>
        @endif
        @if ($errors->any())
            <p role="alert" class="text-red-600">{{ $errors->first() }}</p>
        @endif
        <form method="GET" action="{{ route('users.index', [], false) }}" class="flex flex-wrap items-end gap-3">
            <label class="block">Search<input name="search" value="{{ request('search') }}" maxlength="100"
                    placeholder="Name or email" class="block rounded-xl border px-3 py-2 dark:bg-zinc-900"></label>
            <label class="block">Account type<select name="accountType"
                    class="block rounded-xl border px-3 py-2 dark:bg-zinc-900">
                    <option value="">All account types</option>
                    <option value="personal" @selected(request('accountType') === 'personal')>Personal</option>
                    <option value="business" @selected(request('accountType') === 'business')>Business</option>
                </select></label>
            <button type="submit" class="rounded-xl bg-blue-700 px-4 py-2 text-white">Search</button>
            <a href="{{ route('users.index', [], false) }}" class="rounded-xl border px-4 py-2">Reset</a>
        </form>
        <div class="overflow-x-auto rounded-xl border">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b">
                        <th class="p-3">#</th>
                        <th class="p-3">Name</th>
                        <th class="p-3">Email</th>
                        <th class="p-3">Account type / Roles</th>
                        <th class="p-3">Created</th>
                        <th class="p-3">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $user)
                        <tr class="border-b">
                            <td class="p-3">{{ $users->firstItem() + $loop->index }}</td>
                            <td class="p-3">{{ $user->name }}</td>
                            <td class="p-3">{{ $user->email }}</td>
                            <td class="p-3">{{ $user->account_type_label }}<div class="text-xs text-zinc-500">
                                    {{ $user->roles->pluck('name')->join(', ') ?: 'No role assigned' }}</div>
                            </td>
                            <td class="p-3">{{ $user->created_at?->format('d M Y') }}</td>
                            <td class="p-3">
                                <div class="flex gap-3">
                                    <a class="underline" href="{{ route('users.show', $user, false) }}">View</a>
                                    <a class="underline" href="{{ route('users.edit', $user, false) }}">Edit</a>
                                    <form method="POST" action="{{ route('users.destroy', $user, false) }}"
                                        onsubmit="return confirm('Are you sure you want to delete this user?')">@csrf
                                        @method('DELETE')<button type="submit"
                                            class="text-red-600 underline">Delete</button></form>
                                </div>
                            </td>
                    </tr>@empty<tr>
                            <td colspan="6" class="p-6 text-center">No users found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $users->links('pagination.growya') }}
    </div>
</x-layouts::app>
