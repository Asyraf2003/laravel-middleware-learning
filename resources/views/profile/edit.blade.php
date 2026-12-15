<x-app-layout>
    <x-slot:header>Profil</x-slot:header>
    <section>
        <form method="post" action="{{ route('profile.update') }}">
            @csrf @method('PATCH')
            <label>Nama<input name="name" value="{{ old('name', $user->name) }}" required></label>
            <label>Email<input type="email" name="email" value="{{ old('email', $user->email) }}" required></label>
            <button>Simpan profil</button>
        </form>
    </section>
    <details @if($errors->updatePassword->any()) open @endif>
        <summary>Ubah kata sandi</summary>
        <form method="post" action="{{ route('password.update') }}">
            @csrf @method('PUT')
            <label>Kata sandi lama<input name="current_password" type="password" required></label>
            <label>Kata sandi baru<input name="password" type="password" required></label>
            <label>Ulangi kata sandi<input name="password_confirmation" type="password" required></label>
            <div role="alert">{{ $errors->updatePassword->first() }}</div>
            <button>Ubah kata sandi</button>
        </form>
    </details>
    <details @if($errors->userDeletion->any()) open @endif>
        <summary>Hapus akun saya</summary>
        <form method="post" action="{{ route('profile.destroy') }}">
            @csrf @method('DELETE')
            <label>Konfirmasi kata sandi<input name="password" type="password" required></label>
            <div role="alert">{{ $errors->userDeletion->first() }}</div>
            <button class="danger">Hapus permanen</button>
        </form>
    </details>
</x-app-layout>
