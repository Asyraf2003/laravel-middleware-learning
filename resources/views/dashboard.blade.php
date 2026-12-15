<x-app-layout>
    <x-slot:header>Dashboard</x-slot:header>
    <section>
        <h2>{{ $name }}</h2>
        <p>{{ $email }}</p>
        <h3>Role</h3>
        @forelse($roles as $role)<code>{{ $role }}</code> @empty Belum ada role. @endforelse
        <h3>Gabungan izin</h3>
        @forelse($permissions as $permission)<code>{{ $permission }}</code> @empty Belum ada izin tambahan. @endforelse
    </section>
    <div class="row">
        @if(in_array('access.manage', $permissions, true))<a class="button" href="{{ route('roles.index') }}">Kelola role</a>@endif
        @if(in_array('users.read', $permissions, true))<a class="button" href="{{ route('users.index') }}">Daftar akun</a>@endif
        @if(in_array('reports.read', $permissions, true))<a href="{{ route('reports.read') }}">Baca contoh JSON</a>@endif
        @if(in_array('reports.export', $permissions, true))<a href="{{ route('reports.export') }}">Unduh contoh CSV</a>@endif
    </div>
</x-app-layout>
