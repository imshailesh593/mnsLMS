<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Temporary problem — MNS Institute</title>
    <link rel="icon" href="/favicon.ico">
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #f6f8fd; font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; color: #5b6784; }
        .box { max-width: 460px; margin: 24px; padding: 40px 32px; background: #fff; border: 1px solid #e4e9f4; border-radius: 20px; text-align: center; box-shadow: 0 8px 24px rgba(11,21,48,.07); }
        img { width: 56px; height: 56px; border-radius: 14px; }
        h1 { color: #0b1530; font-size: 24px; margin: 18px 0 10px; letter-spacing: -.02em; }
        p { line-height: 1.6; margin: 0 0 22px; }
        a { display: inline-block; background: #2f6fed; color: #fff; text-decoration: none; font-weight: 700; padding: 12px 24px; border-radius: 12px; }
    </style>
</head>
<body>
    {{-- Deliberately standalone: no layout, no database, so it still renders when the database is down. --}}
    <div class="box">
        <img src="/assets/frontend/default/image/mns-logo.png" alt="MNS Institute">
        <h1>We hit a temporary problem</h1>
        <p>Something went wrong on our side. Please wait a minute and try again. If it keeps happening, contact MNS Institute.</p>
        <a href="/">Try again</a>
    </div>
</body>
</html>
