<!DOCTYPE html>
<html lang="uk" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Вход — Pikhlak Admin</title>
    @vite(['resources/css/app.css'])
</head>
<body class="admin-shell flex min-h-full items-center justify-center bg-slate-950 px-4">
<div class="w-full max-w-md border border-slate-800 bg-slate-900 p-6">
    <div class="mb-6 text-center">
        <h1 class="text-2xl font-bold text-emerald-400">Pikhlak</h1>
        <p class="mt-1 text-sm text-slate-500">Панель управления CRM</p>
    </div>
    <form method="POST" action="{{ route('admin.login') }}" class="space-y-4">
        @csrf
        <div>
            <label class="mb-1 block text-sm text-slate-400">Email</label>
            <input type="email" name="email" value="{{ old('email', 'admin@pikhlak.local') }}" required
                   class="w-full border border-slate-700 bg-slate-800 px-3 py-2 text-white focus:border-emerald-500 focus:outline-none">
        </div>
        <div>
            <label class="mb-1 block text-sm text-slate-400">Пароль</label>
            <input type="password" name="password" value="password" required
                   class="w-full border border-slate-700 bg-slate-800 px-3 py-2 text-white focus:border-emerald-500 focus:outline-none">
        </div>
        @error('email')
            <p class="text-sm text-red-400">{{ $message }}</p>
        @enderror
        <button type="submit" class="w-full bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-500">
            Войти
        </button>
    </form>
</div>
</body>
</html>
