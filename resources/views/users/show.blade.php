<x-layouts::app :title="'User Access Details'">
    <div class="mx-auto max-w-4xl space-y-5 p-6">
        <h1 class="text-2xl font-bold">User Access Details</h1>
        @if (session('success'))
            <p role="status" class="rounded-xl bg-green-100 p-4 text-green-800">{{ session('success') }}</p>
        @endif
        <section class="space-y-2 rounded-xl border p-5">
            <h2 class="text-xl font-semibold">{{ $user->name }}</h2>
            <p>{{ $user->email }}</p>
            <p>Account type: {{ $user->account_type_label }}</p>
            <p>Status: {{ $user->status }}</p>
        </section>
        <div class="grid gap-5 md:grid-cols-2">
            <section class="rounded-xl border p-5">
                <h2 class="mb-3 font-bold">Roles</h2>
                @forelse($user->roles as $role)
                <p>{{ $role->name }}</p>@empty<p>No role assigned.</p>
                @endforelse
            </section>
            <section class="rounded-xl border p-5">
                <h2 class="mb-3 font-bold">Permissions</h2>
                @forelse($permissions as $permission)
                <p>{{ $permission }}</p>@empty<p>No permission assigned.</p>
                @endforelse
            </section>
        </div>
        <div class="flex gap-4"><a class="underline" href="{{ route('users.edit', $user, false) }}">Edit User</a><a
                class="underline" href="{{ route('users.index', [], false) }}">Back to Users</a></div>
    </div>
</x-layouts::app>
