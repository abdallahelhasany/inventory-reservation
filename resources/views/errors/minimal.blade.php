<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') | Inventory Reservation</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Public+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/app.css">
</head>
<body>
<header class="site-header"><div class="inner"><div class="brand"><strong>Abdallah Elhasany</strong><span>Inventory Reservation</span></div></div></header>
<main>
    <div class="error-page card">
        <div class="code">@yield('code')</div>
        <h1>@yield('title')</h1>
        <p class="meta">@yield('message')</p>
        <a class="btn" href="/">Back to stock</a>
    </div>
</main>
<footer class="site-footer">Abdallah Elhasany | عبدالله الحسني</footer>
</body>
</html>
