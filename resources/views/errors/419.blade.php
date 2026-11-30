<x-public-layout seo-title="Page expired">
    <section class="bg-white rounded-2xl shadow-xl p-6 sm:p-8 text-center">
        <h1 class="text-xl sm:text-2xl font-extrabold text-gray-900">This page has expired</h1>
        <p class="mt-3 text-gray-700">It was open for too long. Please go back, refresh the page and try again. Your answers may need to be re-entered.</p>
        <a href="{{ url()->previous() }}" class="mt-5 inline-flex items-center justify-center min-h-[44px] px-6 py-3 bg-brand-primary text-white font-bold rounded-lg">Go back</a>
    </section>
</x-public-layout>
