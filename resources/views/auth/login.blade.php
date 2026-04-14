<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Spoilytics Login</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="login-body">
    <div class="login-wrapper">
        <div class="login-left">
            <img src="{{ asset('images/logo_white.png') }}" alt="Mini Logo" class="mini-logo">
            <h1 class="brand-text">SPOILYTICS</h1>
        </div>

        <div class="login-card">
            <div class="login-logo-wrap">
                <img src="{{ asset('images/logo_blue.png') }}" alt="Spoilytics Logo" class="login-logo">
            </div>

            <form method="POST" action="{{ route('login.post') }}" class="login-form">
                @csrf

                <div class="form-group">
                    <label for="email">username :</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="{{ old('email') }}"
                        placeholder="abcd...."
                        required
                    >
                    @error('email')
                        <small class="error-text">{{ $message }}</small>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="password">password :</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="......"
                        required
                    >
                    @error('password')
                        <small class="error-text">{{ $message }}</small>
                    @enderror
                </div>

                <div class="remember-wrap">
                    <input type="checkbox" name="remember" id="remember">
                    <label for="remember">Remember me</label>
                </div>  

                <button type="submit" class="login-btn">LOGIN</button>
            </form>
        </div>
    </div>
</body>
</html>