<x-layouts::app :title="$user->exists ? 'Edit User' : 'Create User'">
    <div class="mx-auto max-w-xl space-y-5 p-6">
        <h1 class="text-2xl font-bold">{{ $user->exists ? 'Edit User' : 'Create User' }}</h1>
        @if ($errors->any())
            <ul role="alert" class="rounded-xl bg-red-50 p-4 text-red-700">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif
        <form method="POST"
            action="{{ $user->exists ? route('users.update', $user, false) : route('users.store', [], false) }}"
            class="space-y-4 rounded-xl border p-5">
            @csrf @if ($user->exists)
                @method('PATCH')
            @endif
            <label class="block">Name<input name="name" required maxlength="255" value="{{ old('name', $user->name) }}"
                    class="mt-1 block w-full rounded-xl border px-3 py-2 dark:bg-zinc-900"></label>
            <label class="block">Email<input name="email" type="email" required maxlength="255"
                    value="{{ old('email', $user->email) }}"
                    class="mt-1 block w-full rounded-xl border px-3 py-2 dark:bg-zinc-900"></label>
            <label class="block">Password<input name="password" type="password" autocomplete="new-password"
                    minlength="12" @required(!$user->exists)
                    class="mt-1 block w-full rounded-xl border px-3 py-2 dark:bg-zinc-900"></label>
            @if ($user->exists)
                <p class="text-sm text-zinc-500">Leave password blank to keep it unchanged.</p>
            @endif
            <label class="block">Confirm Password<input name="password_confirmation" type="password"
                    autocomplete="new-password"
                    class="mt-1 block w-full rounded-xl border px-3 py-2 dark:bg-zinc-900"></label>
            <div class="flex gap-4"><button type="submit"
                    class="rounded-xl bg-blue-700 px-4 py-2 text-white">{{ $user->exists ? 'Update User' : 'Create User' }}</button><a
                    class="px-4 py-2 underline" href="{{ route('users.index', [], false) }}">Cancel</a></div>
        </form>
    </div>
</x-layouts::app>
