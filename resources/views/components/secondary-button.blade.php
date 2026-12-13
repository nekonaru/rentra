<button {{ $attributes->merge(['type' => 'button', 'class' => 'inline-flex items-center px-4 py-2 bg-[var(--warna-permukaan)] border border-[var(--warna-tepi)] rounded-md font-semibold text-xs text-[var(--warna-teks-redup)] uppercase tracking-widest shadow-sm hover:bg-[var(--warna-latar)] focus:outline-none focus:ring-2 focus:ring-rentra focus:ring-offset-2 disabled:opacity-25 transition ease-in-out duration-150']) }}>
    {{ $slot }}
</button>




