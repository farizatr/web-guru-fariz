<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />

<title>
    {{ filled($title ?? null) ? $title.' - '.config('app.name', 'Laravel') : config('app.name', 'Laravel') }}
</title>

<link rel="icon" href="/favicon.ico" sizes="any">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">

@fonts

@vite(['resources/css/app.css', 'resources/js/app.js'])
{{-- Mode gelap sebagai default untuk browser yang belum pernah memilih (Flux sendiri default "system").
     Hanya sekali per browser (ada penanda), supaya pilihan "System" di Settings > Appearance tetap dihormati:
     Flux menghapus flux.appearance saat memilih System. --}}
<script>
    try {
        if (! localStorage.getItem('flux.appearance.default-gelap')) {
            if (! localStorage.getItem('flux.appearance')) {
                localStorage.setItem('flux.appearance', 'dark');
            }
            localStorage.setItem('flux.appearance.default-gelap', '1');
        }
    } catch {}
</script>
@fluxAppearance
