{{-- Ganti mode terang/gelap. $flux.dark milik Flux menyimpan pilihan (localStorage), sama dengan Settings > Appearance. --}}
<flux:button x-data x-on:click="$flux.dark = ! $flux.dark" variant="subtle" size="sm" square aria-label="Ganti mode terang/gelap" {{ $attributes }}>
    <flux:icon.moon variant="mini" class="dark:hidden" />
    <flux:icon.sun variant="mini" class="hidden dark:block" />
</flux:button>
