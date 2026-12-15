@props(['role' => null, 'permissions'])
<form method="post" action="{{ $role ? route('roles.update', $role['code']) : route('roles.store') }}">
    @csrf
    @if($role)
        @method('PUT')
    @else
        <label>Kode<input name="code" pattern="[a-z][a-z0-9_\-]{0,63}" placeholder="editor" required></label>
    @endif
    <label>Nama role<input name="name" value="{{ $role['name'] ?? '' }}" required maxlength="100"></label>
    <fieldset>
        <legend>Izin</legend>
        @foreach($permissions as $key => $label)
            <label><input type="checkbox" name="permissions[]" value="{{ $key }}" @checked(in_array($key, $role['permissions'] ?? [], true))>
                <code>{{ $key }}</code> {{ $label }}
            </label>
        @endforeach
    </fieldset>
    <button>{{ $role ? 'Simpan perubahan' : 'Buat role' }}</button>
</form>
