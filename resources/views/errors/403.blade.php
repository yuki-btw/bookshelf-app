<x-app-layout>
    <div class="max-w-xl mx-auto py-16 text-center">
        <p class="text-6xl font-bold text-gray-300">403</p>
        <p class="mt-4 text-lg text-gray-700">アクセス権限がありません。</p>
        <a href="{{ route('books.index') }}" class="mt-6 inline-block text-indigo-600 underline">書籍一覧へ戻る</a>
    </div>
</x-app-layout>
