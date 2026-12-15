<x-guest-layout>
    <h1>Masuk</h1>
    <x-auth-session-status :status="session('status')" />
    <form method="post" action="{{ route('login') }}">
        @csrf
        <label>Email<input type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus></label>
        <label>Kata sandi<input type="password" name="password" autocomplete="current-password" required></label>
        @if($errors->any())<div role="alert">{{ $errors->first() }}</div>@endif
        <div class="row">
            <label><input type="checkbox" name="remember"> Ingat saya</label>
            <a href="{{ route('password.request') }}">Lupa kata sandi?</a>
        </div>
        <button>Masuk</button>
        <a href="{{ route('register') }}">Daftar akun</a>
    </form>
</x-guest-layout>
