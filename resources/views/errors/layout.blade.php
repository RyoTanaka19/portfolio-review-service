{{-- エラーの画面。画面の部品（React）が読み込めないときも出せるように、これだけで表示する --}}
<!DOCTYPE html>
<html lang="ja">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex">
        <title>@yield('title') - PortfolioReview</title>
        <link rel="icon" type="image/png" href="/images/favicon.png">
        <style>
            body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; background: #faf5ff; color: #374151; font-family: sans-serif; }
            main { box-sizing: border-box; width: 100%; max-width: 32rem; padding: 2rem 1rem; text-align: center; }
            h1 { margin: 0 0 1rem; font-size: 1.5rem; color: #9333ea; }
            p { margin: 0 0 2rem; line-height: 1.8; }
            a { display: inline-block; padding: 0.625rem 1.25rem; border-radius: 0.375rem; background: #9333ea; color: #fff; text-decoration: none; }
            a:hover { background: #7e22ce; }
        </style>
    </head>
    <body>
        <main>
            <h1>@yield('title')</h1>
            <p>@yield('message')</p>
            <a href="/">トップに戻る</a>
        </main>
    </body>
</html>
