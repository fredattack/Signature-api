<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __('waitlist.title') }}</title>
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #c7d1b3; color: #2c2c2c; font: 18px/1.5 Inter, system-ui, sans-serif; }
        main { box-sizing: border-box; width: min(460px, calc(100% - 32px)); padding: 32px; background: #fff; border: 4px solid #2c2c2c; border-radius: 28px; text-align: center; }
        h1 { margin: 0 0 16px; font-size: 32px; line-height: 1.1; font-weight: 900; letter-spacing: -.03em; }
        p { margin: 0 0 24px; }
        p:last-child { margin: 0; }
        button { width: 100%; min-height: 56px; border: 0; border-radius: 14px; background: #6b7a3f; color: #fff; font: inherit; font-size: 19px; font-weight: 700; cursor: pointer; }
        button:focus-visible { outline: 3px solid #2c2c2c; outline-offset: 3px; }
    </style>
</head>
<body>
<main>
    @if ($left)
        <h1>{{ __('waitlist.left') }}</h1>
        <p>{{ __('waitlist.left_detail') }}</p>
    @else
        <h1>{{ __('waitlist.title') }}</h1>
        <p>{{ __('waitlist.question') }}</p>
        <form method="post">
            <button>{{ __('waitlist.confirm') }}</button>
        </form>
    @endif
</main>
</body>
</html>
