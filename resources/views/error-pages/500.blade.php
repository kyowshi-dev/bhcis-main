<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Server Error - BHCIS Sta. Ana</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root {
            --primary: #0d4a3c;
            --ink: #0f172a;
            --ink-muted: #64748b;
            --border: #e2e8f0;
            --danger: #dc2626;
            --bg-page: #f4f7f5;
        }
        body { font-family: 'Public Sans', system-ui, sans-serif; margin: 0; background: var(--bg-page); color: var(--ink); }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center">
    <div class="text-center max-w-md mx-auto p-8">
        <div class="mb-6">
            <i class="fa-solid fa-server text-6xl" style="color: var(--danger);"></i>
        </div>
        <h1 class="font-display text-3xl font-semibold mb-2" style="color: var(--ink);">Server Error</h1>
        <p class="text-base mb-6" style="color: var(--ink-muted);">Something went wrong on our end. Please try again or reload the page.</p>
        <div class="flex gap-3 justify-center">
            <button onclick="window.location.reload()" class="px-6 py-2 rounded-xl text-white text-sm font-semibold transition" style="background: var(--primary);">Reload Page</button>
            <a href="{{ url('/') }}" class="px-6 py-2 rounded-xl text-sm font-semibold transition" style="background: var(--border); color: var(--ink); text-decoration: none;">Go Home</a>
        </div>
    </div>
</body>
</html>
