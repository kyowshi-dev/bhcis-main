<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Page Not Found - BHCIS Sta. Ana</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root {
            --primary: #0d4a3c;
            --ink: #0f172a;
            --ink-muted: #64748b;
            --border: #e2e8f0;
            --accent-blue: #0284c7;
            --bg-page: #f4f7f5;
        }
        body { font-family: 'Public Sans', system-ui, sans-serif; margin: 0; background: var(--bg-page); color: var(--ink); }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center">
    <div class="text-center max-w-md mx-auto p-8">
        <div class="mb-6">
            <i class="fa-solid fa-map-location-dot text-6xl" style="color: var(--accent-blue);"></i>
        </div>
        <h1 class="font-display text-3xl font-semibold mb-2" style="color: var(--ink);">Page Not Found</h1>
        <p class="text-base mb-6" style="color: var(--ink-muted);">The page you are looking for may have been moved, deleted, or never existed.</p>
        <div class="flex gap-3 justify-center">
            <a href="{{ url()->previous() ?? '/' }}" class="px-6 py-2 rounded-xl text-sm font-semibold transition" style="background: var(--border); color: var(--ink); text-decoration: none;">Go Back</a>
            <a href="{{ url('/') }}" class="px-6 py-2 rounded-xl text-white text-sm font-semibold transition" style="background: var(--primary); text-decoration: none;">Go Home</a>
        </div>
    </div>
</body>
</html>
