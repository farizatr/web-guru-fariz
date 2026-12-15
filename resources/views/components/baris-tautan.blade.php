{{--
    Baris tabel daftar yang seluruhnya bisa diklik untuk membuka halaman detail.
    Tautan aslinya <a> di sel panah (bisa Tab + Enter, wire:navigate); klik di bagian lain baris meneruskan ke tautan itu.
    Gaya hover/fokus ada di resources/css/app.css (.baris-tautan).

    Pemakaian: <x-baris-tautan :href="route(...)" label="Buka ..." wire:key="..."> ...sel... </x-baris-tautan>
    Tambahkan satu <flux:table.column> kosong di header untuk kolom panah.
--}}
@props(['href', 'label'])

<flux:table.row
    x-data
    x-on:click="if (! $event.target.closest('a, button, input, select, textarea, label')) $refs.tautan.click()"
    {{ $attributes->class('baris-tautan') }}
>
    {{ $slot }}
    <flux:table.cell align="end" class="w-10">
        <a href="{{ $href }}" wire:navigate x-ref="tautan" aria-label="{{ $label }}" class="baris-tautan-panah inline-flex">
            <flux:icon.chevron-right variant="mini" />
        </a>
    </flux:table.cell>
</flux:table.row>
