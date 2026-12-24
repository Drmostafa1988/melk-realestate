<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 | مِلك</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@600;800;900&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-melk-cream text-melk-ink flex items-center justify-center p-6">
    <div class="max-w-md w-full rounded-3xl bg-white p-8 sm:p-10 text-center border border-melk-sand shadow-lg space-y-4">
        <p class="text-6xl font-black text-melk-terracotta">403</p>
        <h1 class="text-2xl font-black">غير مصرح لك بالوصول</h1>
        <p class="text-sm text-melk-muted">ليست لديك الصلاحية الكافية لعرض هذه الصفحة أو تنفيذ هذا الإجراء.</p>
        <a href="{{ url('/') }}" class="inline-flex items-center justify-center min-h-[46px] px-6 rounded-xl bg-melk-emerald text-white font-extrabold text-sm hover:bg-melk-emerald-dark transition">العودة للرئيسية</a>
    </div>
</body>
</html>
