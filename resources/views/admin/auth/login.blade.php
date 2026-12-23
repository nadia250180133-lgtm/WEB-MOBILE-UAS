<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin — LET'S PAY</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>body { font-family: 'Poppins', sans-serif; }</style>
</head>
<body class="min-h-screen bg-gradient-to-br from-[#081733] via-[#0D254C] to-[#1B3E9E] flex items-center justify-center p-6">
    <div class="w-full max-w-md bg-white rounded-3xl shadow-2xl overflow-hidden">
        <div class="bg-[#0D254C] px-8 py-8 text-center text-white relative">
            <div class="w-14 h-14 mx-auto mb-3 rounded-2xl bg-gradient-to-br from-blue-400 to-indigo-600 flex items-center justify-center font-extrabold text-2xl shadow-lg">
                LP
            </div>
            <h1 class="text-2xl font-extrabold tracking-wide">LET'S PAY</h1>
            <p class="text-xs text-blue-200 mt-1">Admin Dashboard &amp; Flutter Database Sync</p>
        </div>

        <div class="p-8">
            @if(session('error'))
                <div class="mb-4 px-4 py-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs">
                    {{ session('error') }}
                </div>
            @endif
            @if(session('success'))
                <div class="mb-4 px-4 py-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs">
                    {{ session('success') }}
                </div>
            @endif
            @if($errors->any())
                <div class="mb-4 px-4 py-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs">
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('admin.login.submit') }}" method="POST" class="space-y-5">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Email Administrator</label>
                    <input type="email" name="email" value="{{ old('email', 'admin@letspay.com') }}" required
                           class="w-full px-4 py-3 rounded-xl border border-slate-300 focus:border-[#1B3E9E] focus:ring-2 focus:ring-blue-100 outline-none text-sm">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Kata Sandi</label>
                    <input type="password" name="password" value="" placeholder="Masukkan kata sandi admin" required
                           class="w-full px-4 py-3 rounded-xl border border-slate-300 focus:border-[#1B3E9E] focus:ring-2 focus:ring-blue-100 outline-none text-sm">
                </div>

                <div class="flex items-center justify-between text-xs">
                    <label class="inline-flex items-center gap-2 text-slate-600 cursor-pointer">
                        <input type="checkbox" name="remember" class="rounded border-slate-300 text-[#1B3E9E]">
                        Ingat sesi saya
                    </label>
                </div>

                <button type="submit"
                        class="w-full py-3.5 rounded-xl bg-[#1B3E9E] hover:bg-[#132F65] text-white font-semibold text-sm shadow-lg shadow-blue-900/20 transition">
                    Masuk ke Dashboard
                </button>
            </form>

            <div class="mt-6 p-4 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-600">
                <div class="font-semibold text-slate-800 mb-1">Akun Default Admin:</div>
                <div>Email: <code class="font-mono text-[#1B3E9E]">admin@letspay.com</code></div>
                <div>Password: <code class="font-mono text-[#1B3E9E]">admin123</code></div>
            </div>
        </div>
    </div>
</body>
</html>
