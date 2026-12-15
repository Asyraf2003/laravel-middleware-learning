<x-app-layout>
    <x-slot:header>Daftar akun</x-slot:header>
    <form class="row" method="get" action="{{ route('users.index') }}">
        <input aria-label="Cari nama atau email" type="search" name="q" placeholder="Nama atau email" value="{{ $query }}">
        <button>Cari</button>
        @if($roles)<a href="{{ route('roles.index') }}">Kelola role</a>@endif
    </form>
    @forelse($items as $account)
        <details>
            <summary>{{ $account['name'] }} · {{ $account['email'] }}
                @foreach($account['roles'] as $code)<code>{{ $code }}</code> @endforeach
            </summary>
            @if($roles)
                <form method="post" action="{{ route('users.roles', $account['id']) }}">
                    @csrf @method('PUT')
                    <fieldset><legend>Role akun</legend>
                        @foreach($roles as $role)
                            <label><input type="checkbox" name="roles[]" value="{{ $role['code'] }}" @checked(in_array($role['code'], $account['roles'], true))>
                                {{ $role['name'] }} <code>{{ $role['code'] }}</code>
                            </label>
                        @endforeach
                    </fieldset>
                    <button>Simpan role</button>
                </form>
            @endif
            @if(in_array('users.update', $permissions, true))
                <a href="{{ route('users.edit', $account['id']) }}">Edit akun</a>
            @endif
            @if(in_array('users.delete', $permissions, true))
                <form method="post" action="{{ route('users.destroy', $account['id']) }}">
                    @csrf @method('DELETE')
                    <label><input type="checkbox" required> Konfirmasi hapus akun ini</label>
                    <button class="danger">Hapus akun</button>
                </form>
            @endif
        </details>
    @empty
        <p>Akun tidak ditemukan.</p>
    @endforelse
    <div class="row">
        @if($page > 1)<a href="{{ request()->fullUrlWithQuery(['page' => $page - 1]) }}">Sebelumnya</a>@endif
        {{ $total }} akun · Halaman {{ $page }} / {{ $pages }}
        @if($page < $pages)<a href="{{ request()->fullUrlWithQuery(['page' => $page + 1]) }}">Berikutnya</a>@endif
    </div>
</x-app-layout>
