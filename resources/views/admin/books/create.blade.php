@extends('layouts.admin')
@section('title', 'Add Book')
@section('page-title', 'Add Book')

@section('content')
    <div class="max-w-3xl pt-2" x-data="bookForm()">

        {{-- Barcode lookup --}}
        <div class="bg-white rounded-xl border border-gray-200 p-6 mb-6">
            <h3 class="font-semibold text-gray-800 mb-4">Scan ISBN Barcode (Optional)</h3>

            {{-- USB scanner input --}}
            <div class="flex gap-3 mb-4">
                <input type="text" x-model="isbnInput"
                       @keydown.enter.prevent="lookupIsbn"
                       placeholder="Scan or type ISBN and press Enter…"
                       class="flex-1 border border-gray-300 rounded-lg px-4 py-2.5 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <button @click="lookupIsbn" type="button"
                        class="bg-indigo-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-indigo-700">
                    Lookup
                </button>
                <button @click="toggleCamera" type="button"
                        class="border border-gray-300 text-gray-700 px-4 py-2 rounded-lg text-sm font-medium hover:bg-gray-50">
                    Camera
                </button>
            </div>

            {{-- Camera scanner --}}
            <div x-show="cameraOn" x-cloak class="mb-4">
                <div id="isbn-qr-reader" class="rounded-xl overflow-hidden"></div>
            </div>

            <div x-show="lookupLoading" class="text-sm text-gray-500 animate-pulse">Looking up ISBN…</div>
            <div x-show="lookupError" x-text="lookupError" class="text-sm text-red-600 mt-1"></div>
        </div>

        {{-- Book form --}}
        <form method="POST" action="{{ route('admin.books.store') }}">
            @csrf
            @if(isset($pending) && $pending)
                <input type="hidden" name="pending_id" value="{{ $pending->id }}">
                <input type="hidden" name="cover_url" value="{{ $pending->cover_url }}">
            @endif
            <div class="bg-white rounded-xl border border-gray-200 p-6 space-y-5">
                <h3 class="font-semibold text-gray-800">Book Details</h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Title *</label>
                        <input type="text" name="title" x-model="form.title" required
                               class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 @error('title') border-red-400 @enderror"
                               value="{{ old('title') }}">
                        @error('title') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Author *</label>
                        <input type="text" name="author" x-model="form.author" required
                               class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                               value="{{ old('author') }}">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">ISBN</label>
                        <input type="text" name="isbn" x-model="form.isbn"
                               class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-indigo-500"
                               value="{{ old('isbn') }}">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Publisher</label>
                        <input type="text" name="publisher" x-model="form.publisher"
                               class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                               value="{{ old('publisher') }}">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Year Published</label>
                        <input type="number" name="published_year" x-model="form.published_year"
                               min="1000" max="{{ date('Y') }}"
                               class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                               value="{{ old('published_year') }}">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Genre</label>
                        <input type="text" name="genre" x-model="form.genre"
                               class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                               value="{{ old('genre') }}">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Language</label>
                        <input type="text" name="language" x-model="form.language" value="{{ old('language', 'English') }}"
                               class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                        <textarea name="description" rows="3"
                                  class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">{{ old('description') }}</textarea>
                    </div>
                </div>

                <hr class="border-gray-100">

                {{-- First copy --}}
                <h3 class="font-semibold text-gray-800">First Copy</h3>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Copy Barcode</label>
                        <input type="text" name="barcode" placeholder="Auto-generated if blank"
                               class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-indigo-500"
                               value="{{ old('barcode') }}">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Condition</label>
                        <select name="condition"
                                class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            @foreach(['new', 'good', 'fair', 'damaged'] as $c)
                                <option value="{{ $c }}" {{ old('condition') == $c ? 'selected' : '' }}>{{ ucfirst($c) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Rack Location</label>
                        <input type="text" name="rack_location" value="{{ old('rack_location') }}"
                               class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-3 mt-4">
                <button type="submit"
                        class="bg-indigo-600 text-white px-6 py-2.5 rounded-lg text-sm font-medium hover:bg-indigo-700 transition-colors">
                    Save Book
                </button>
                <a href="{{ route('admin.books.index') }}"
                   class="text-sm text-gray-600 hover:text-gray-800">Cancel</a>
            </div>
        </form>
    </div>

    @push('scripts')
        <script>
            function bookForm() {
                return {
                    isbnInput: '',
                    cameraOn: false,
                    lookupLoading: false,
                    lookupError: '',
                    qrScanner: null,
                    form: {
                        title: '{{ old('title', $pending->title ?? '') }}',
                        author: '{{ old('author', $pending->author ?? '') }}',
                        isbn: '{{ old('isbn', $pending->isbn ?? $pending->barcode ?? '') }}',
                        publisher: '{{ old('publisher', $pending->publisher ?? '') }}',
                        published_year: '{{ old('published_year', $pending->published_year ?? '') }}',
                        genre: '{{ old('genre', $pending->genre ?? '') }}',
                        language: '{{ old('language', 'English') }}',
                    },

                    async lookupIsbn() {
                        const isbn = this.isbnInput.trim();
                        if (!isbn) return;
                        this.lookupLoading = true;
                        this.lookupError = '';
                        try {
                            const res = await fetch(`https://openlibrary.org/api/books?bibkeys=ISBN:${isbn}&format=json&jscmd=data`);
                            const data = await res.json();
                            const key = `ISBN:${isbn}`;
                            if (data[key]) {
                                const book = data[key];
                                this.form.title          = book.title ?? this.form.title;
                                this.form.author         = book.authors?.[0]?.name ?? this.form.author;
                                this.form.publisher      = book.publishers?.[0]?.name ?? this.form.publisher;
                                this.form.published_year = book.publish_date?.match(/\d{4}/)?.[0] ?? this.form.published_year;
                                this.form.isbn           = isbn;
                            } else {
                                this.form.isbn   = isbn;
                                this.lookupError = 'ISBN not found in OpenLibrary. Please fill details manually.';
                            }
                        } catch {
                            this.lookupError = 'Lookup failed. Fill in manually.';
                            this.form.isbn = isbn;
                        }
                        this.lookupLoading = false;
                    },

                    toggleCamera() {
                        if (this.cameraOn) {
                            this.qrScanner?.stop();
                            this.cameraOn = false;
                        } else {
                            this.cameraOn = true;
                            this.$nextTick(() => {
                                this.qrScanner = new Html5Qrcode('isbn-qr-reader');
                                this.qrScanner.start(
                                    { facingMode: 'environment' },
                                    { fps: 10, qrbox: { width: 300, height: 150 } },
                                    (code) => {
                                        this.isbnInput = code;
                                        this.qrScanner.stop();
                                        this.cameraOn = false;
                                        this.lookupIsbn();
                                    },
                                    () => {}
                                );
                            });
                        }
                    },
                }
            }
        </script>
    @endpush
@endsection
