<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Akses web ditutup</title>
    <style>
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 1.5rem; box-sizing: border-box; font-family: system-ui, sans-serif; background: #f3f4f6; color: #111827; }
        main { max-width: 24rem; width: 100%; background: #fff; border-radius: 1rem; padding: 2rem 1.5rem; text-align: center; box-shadow: 0 1px 4px rgba(0,0,0,.08); }
        h1 { font-size: 1.125rem; margin: 0 0 .75rem; }
        p { font-size: .9rem; line-height: 1.5; color: #4b5563; margin: 0; white-space: pre-line; }
        a { display: inline-block; margin-top: 1.25rem; font-size: .8rem; color: #2563eb; }
        button { margin-top: 1.25rem; border: 0; border-radius: .5rem; padding: .6rem 1.5rem; background: #2563eb; color: #fff; font-weight: 600; cursor: pointer; }
    </style>
</head>
<body>
<main>
    <h1>Akses web sedang ditutup</h1>
    <p>{{ $pesan ?: ($bagian === 'teknisi' ? 'Silakan gunakan aplikasi PACCING di HP Android Anda.' : 'Silakan hubungi kami untuk informasi lebih lanjut.') }}</p>
    @auth
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit">Keluar</button>
        </form>
    @endauth
    @if (request()->routeIs('login'))
        <a href="{{ \App\Support\Url::panel('admin') }}">Masuk sebagai admin</a>
    @endif
</main>
</body>
</html>
