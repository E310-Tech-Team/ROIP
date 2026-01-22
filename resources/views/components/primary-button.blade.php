<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center px-6 py-3 bg-brand-primary border border-transparent rounded-lg font-bold text-xs text-white uppercase tracking-widest hover:bg-brand-dark-green hover:shadow-xl transform hover:-translate-y-1 focus:bg-brand-dark-green active:bg-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-accent focus:ring-offset-2 transition ease-in-out duration-300']) }}>
    {{ $slot }}
</button>
