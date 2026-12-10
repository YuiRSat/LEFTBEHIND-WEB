<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}"><title>Sign up · commonplace</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}"><script defer src="{{ asset('js/app.js') }}"></script>
</head>
<body class="auth-page">
<main class="auth-layout">
    <aside class="auth-story">
        <a class="auth-brand" href="{{ route('signup') }}">commonplace</a>
        <div class="story-copy">
            <p class="eyebrow">A LITTLE LESS FRICTION. A LOT MORE FOCUS.</p>
            <h1>Your space.<br>All together.</h1>
            <p>One place to pick up where you left off.<br>Make this space yours and feel at home.</p>
            <div class="story-cta">
                <p class="eyebrow">ALREADY HERE?</p>
                <h2>Welcome back.</h2>
                <p>Sign in and pick up where you left off.</p>
                <a class="story-button" href="{{ route('login') }}">Log in to your account</a>
            </div>
        </div>
    </aside>
    <section class="auth-main">
        <div class="auth-form-wrap signup-wrap">
            <nav class="auth-tabs" aria-label="Account pages"><a href="{{ route('login') }}">Log in</a><a class="active" aria-current="page" href="{{ route('signup') }}">Sign up</a><span aria-disabled="true">Admin</span></nav>
            <h2>Create your account</h2>
            <p class="auth-lead">Get started with your personal space.</p>
            @if($errors->any())<div class="flash warning" role="alert">{{ $errors->first() }}</div>@endif
            <form class="auth-form" method="post" action="{{ route('signup.store') }}">@csrf
                <div class="field"><label for="name">Your name</label><input id="name" name="name" autocomplete="name" value="{{ old('name') }}" placeholder="How should we greet you?" required maxlength="80" autofocus></div>
                <div class="field"><label for="email">Email address</label><input id="email" name="email" type="email" autocomplete="email" value="{{ old('email') }}" placeholder="you@example.com" required></div>
                <div class="field"><label for="password">Password</label><div class="password-control"><input id="password" name="password" type="password" autocomplete="new-password" placeholder="At least 8 characters" required minlength="8"><button class="password-toggle" type="button" data-toggle-password="password" aria-controls="password" aria-pressed="false">Show</button></div></div>
                <div class="field"><label for="password_confirmation">Confirm password</label><div class="password-control"><input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" placeholder="Enter your password again" required minlength="8"><button class="password-toggle" type="button" data-toggle-password="password_confirmation" aria-controls="password_confirmation" aria-pressed="false">Show</button></div></div>
                <button class="btn auth-submit" type="submit">Create account</button>
            </form>
            <p class="auth-switch">Already have an account? <a href="{{ route('login') }}">Log in</a></p>
            <p class="auth-terms">By continuing, you agree to our Terms of Service<br>and Privacy Policy.</p>
        </div>
    </section>
</main>
</body>
</html>
