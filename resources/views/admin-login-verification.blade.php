<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin verification | Meoxstore</title>
    <link href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
</head>
<body class="bg-light">
    <main class="container">
        <div class="mx-auto py-5" style="max-width: 420px;">
            <form class="card border-0 shadow-sm p-4" method="POST" action="{{ route('login.verify.submit') }}">
                @csrf
                <h1 class="h4 mb-2">Verify admin sign-in</h1>
                <p class="text-muted small">Enter the 6-digit code sent to your admin email. The code expires in 10 minutes.</p>

                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
                @endif

                <label class="form-label" for="code">Verification code</label>
                <input class="form-control text-center fs-4 @error('code') is-invalid @enderror" id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required autofocus>
                @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <button class="btn btn-primary mt-3 w-100" type="submit">Verify and continue</button>
            </form>
        </div>
    </main>
</body>
</html>
