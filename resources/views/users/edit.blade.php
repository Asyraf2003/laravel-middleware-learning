<x-app-layout>
    <x-slot:header>Edit akun</x-slot:header>
    <section>
        <form method="post" action="{{ route('users.update', $account['id']) }}">
            @csrf @method('PATCH')
            <label>Nama<input name="name" value="{{ old('name', $account['name']) }}" required></label>
            <label>Email<input type="email" name="email" value="{{ old('email', $account['email']) }}" required></label>
            <label>Kata sandi baru (opsional)<input type="password" name="password" autocomplete="new-password"></label>
            <button>Simpan akun</button>
            <a href="{{ route('users.index') }}">Kembali</a>
        </form>
    </section>
</x-app-layout>
