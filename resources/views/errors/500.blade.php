<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Terjadi kesalahan pada server</title>
    <style>
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; background: #f8fafc; font-family: 'Segoe UI', Arial, sans-serif; color: #1e293b; }
        .kotak { text-align: center; padding: 32px 24px; max-width: 420px; }
        .kode { font-size: 64px; font-weight: 700; color: #f97316; line-height: 1; }
        h1 { font-size: 20px; margin: 12px 0 8px; }
        p { color: #64748b; line-height: 1.6; margin: 0 0 20px; }
        a { display: inline-block; background: #f97316; color: #fff; text-decoration: none; padding: 10px 22px; border-radius: 8px; font-weight: 600; }
    </style>
</head>
<body>
    <div class="kotak">
        <div class="kode">500</div>
        <h1>Terjadi kesalahan pada server</h1>
        <p>Maaf, ada gangguan di sisi kami. Silakan coba lagi beberapa saat lagi. Jika masih terjadi, hubungi admin.</p>
        <a href="{{ url('/') }}">Kembali ke Beranda</a>
    </div>
</body>
</html>
