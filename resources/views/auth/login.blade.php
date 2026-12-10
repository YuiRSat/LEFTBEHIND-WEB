<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}"><title>Log in · commonplace</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}"><script defer src="{{ asset('js/app.js') }}"></script>
</head>
<body class="auth-page">
<main class="auth-layout">
    <aside class="auth-story">
        <a class="auth-brand" href="{{ route('login') }}">commonplace</a>
        <div class="story-copy">
            <p class="eyebrow">A LITTLE LESS FRICTION. A LOT MORE FOCUS.</p>
            <h1>Your space.<br>All together.</h1>
            <p>One place to pick up where you left off.<br>Sign in, settle in, and make yourself at home.</p>
            <div class="story-cta">
                <p class="eyebrow">NEW HERE?</p>
                <h2>Good things start here.</h2>
                <p>Create an account and make this space yours.</p>
                <a class="story-button" href="{{ route('signup') }}">Create an account</a>
            </div>
        </div>
    </aside>
    <section class="auth-main">
        <div class="auth-form-wrap">
            <nav class="auth-tabs" aria-label="Account pages"><a class="active" aria-current="page" href="{{ route('login') }}">Log in</a><a href="{{ route('signup') }}">Sign up</a><span aria-disabled="true">Admin</span></nav>
            <h2>Welcome back</h2>
            <p class="auth-lead">Enter your details to access your account.</p>
            @if($errors->any())<div class="flash warning" role="alert">{{ $errors->first() }}</div>@endif
            <form class="auth-form" method="post" action="{{ route('login.store') }}">@csrf
                <div class="field"><label for="email">Email address</label><input id="email" name="email" type="email" autocomplete="email" value="{{ old('email') }}" placeholder="you@example.com" required autofocus></div>
                <div class="field"><div class="field-label-row"><label for="password">Password</label><span>Forgot password?</span></div><div class="password-control"><input id="password" name="password" type="password" autocomplete="current-password" placeholder="Enter your password" required><button class="password-toggle" type="button" data-toggle-password="password" aria-controls="password" aria-pressed="false">Show</button></div></div>
                <button class="btn auth-submit" type="submit">Log in</button>
            </form>
            <p class="auth-switch">Don’t have an account? <a href="{{ route('signup') }}">Sign up</a></p>
            <div class="auth-admin-note"><div><strong>Managing the workspace?</strong><small>Use your administrator account.</small></div><span>Admin login →</span></div>
            <p class="auth-terms">By continuing, you agree to our Terms of Service<br>and Privacy Policy.</p>
        </div>
    </section>
</main>
</body>
</html>
