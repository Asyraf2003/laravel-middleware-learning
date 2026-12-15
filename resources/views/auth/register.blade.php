<x-guest-layout>
    <h1>Daftar akun</h1>
    <form method="post" action="{{ route('register') }}">
        @csrf
        <label>Nama<input name="name" value="{{ old('name') }}" required autofocus></label>
        <label>Email<input type="email" name="email" value="{{ old('email') }}" autocomplete="username" required></label>
        <label>Kata sandi<input type="password" name="password" autocomplete="new-password" required></label>
        <label>Ulangi kata sandi<input type="password" name="password_confirmation" autocomplete="new-password" required></label>
        @if($errors->any())<div role="alert">{{ $errors->first() }}</div>@endif
        <button>Daftar</button>
        <a href="{{ route('login') }}">Kembali ke login</a>
    </form>
</x-guest-layout>
