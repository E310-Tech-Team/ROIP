<x-public-layout seo-title="Reach4Christ Regional Team Nomination">
    <section class="bg-white rounded-2xl shadow-xl p-6 sm:p-8 text-center">
        <h1 class="text-2xl font-extrabold text-gray-900">Nomination received</h1>
        <p class="mt-2 text-gray-700">Thank you. The nomination for <strong>{{ $nomination->region->name }}</strong> has been submitted.</p>

        <p class="mt-6 text-xs font-semibold uppercase tracking-widest text-gray-500">Your reference code</p>
        <p class="mt-1 text-3xl font-extrabold tracking-widest text-brand-primary" data-testid="reference">{{ $nomination->reference }}</p>

        <p class="mt-6 text-sm text-gray-600">
            Please keep this code. To change anything, contact the R4C admin and quote it.
            @if ($nomination->submitter_email)
                A receipt is on its way to {{ $nomination->submitter_email }}.
            @endif
        </p>
    </section>
</x-public-layout>
