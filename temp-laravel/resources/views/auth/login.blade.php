
<h2>Login</h2>

<form method="POST" action="/login">
    @csrf

    <label>Email</label>
    <input type="email" name="email" value="{{ old('email') }}">
    @error('email')
        <p>{{ $message }}</p>
    @enderror

    <br><br>

    <label>Password</label>
    <input type="password" name="password">
    @error('password')
        <p>{{ $message }}</p>
    @enderror

    <br><br>

    <button type="submit">Login</button>
</form>

<a href="/register">Register</a>