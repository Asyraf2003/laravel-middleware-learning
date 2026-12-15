<x-app-layout>
    <x-slot:header>Kelola role</x-slot:header>
    <div class="row">
        <a href="{{ route('users.index') }}">Pasang role ke akun</a>
        <a href="{{ route('roles.export') }}">Ekspor JSON</a>
    </div>
    <details>
        <summary>Tambah role</summary>
        <x-role-form :permissions="$permissions" />
    </details>
    @foreach($roles as $role)
        <details>
            <summary>{{ $role['name'] }} <code>{{ $role['code'] }}</code> · {{ count($role['permissions']) }} izin</summary>
            <x-role-form :role="$role" :permissions="$permissions" />
            @unless(in_array($role['code'], ['admin', 'user'], true))
                <form method="post" action="{{ route('roles.destroy', $role['code']) }}">
                    @csrf @method('DELETE')
                    <button class="danger">Hapus role {{ $role['code'] }}</button>
                </form>
            @endunless
        </details>
    @endforeach
    <details>
        <summary>Impor JSON</summary>
        <p>Kode yang sama akan diperbarui. Role di luar file dan penugasan akun tetap dipertahankan.</p>
        <form method="post" enctype="multipart/form-data" action="{{ route('roles.import') }}">
            @csrf
            <label>File JSON versi 1 (maksimal 1 MiB)<input type="file" name="document" accept=".json" required></label>
            <button>Impor role</button>
        </form>
    </details>
</x-app-layout>
