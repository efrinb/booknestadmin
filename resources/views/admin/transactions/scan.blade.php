@extends('layouts.admin')
@section('title', 'Issue / Return')
@section('page-title', 'Issue & Return Scanner')

@section('content')
    <div class="max-w-2xl mx-auto pt-2" x-data="scanStation()">

        {{-- Mode toggle --}}
        <div class="flex bg-white border border-gray-200 rounded-xl p-1 mb-6">
            <button @click="mode = 'issue'"
                    :class="mode === 'issue' ? 'bg-indigo-600 text-white' : 'text-gray-600 hover:bg-gray-50'"
                    class="flex-1 py-2.5 rounded-lg text-sm font-medium transition-colors">
                Issue Book
            </button>
            <button @click="mode = 'return'"
                    :class="mode === 'return' ? 'bg-indigo-600 text-white' : 'text-gray-600 hover:bg-gray-50'"
                    class="flex-1 py-2.5 rounded-lg text-sm font-medium transition-colors">
                Return Book
            </button>
        </div>

        {{-- ISSUE mode --}}
        <div x-show="mode === 'issue'" x-cloak class="space-y-4">

            {{-- Step 1: Member barcode --}}
            <div class="bg-white rounded-xl border-2 p-5 transition-colors"
                 :class="memberData ? 'border-green-300' : 'border-gray-200'">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="font-semibold text-gray-800">
                        <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-indigo-100 text-indigo-700 text-xs font-bold mr-2">1</span>
                        Member Card
                    </h3>
                    <button @click="toggleCamera('member')" type="button"
                            class="text-xs border border-gray-300 text-gray-600 px-3 py-1.5 rounded-lg hover:bg-gray-50">
                        Camera
                    </button>
                </div>

                <div id="member-qr-reader" x-show="activeCamera === 'member'" x-cloak class="mb-3 rounded-xl overflow-hidden"></div>

                <div class="flex gap-2">
                    <input type="text" x-model="memberBarcode"
                           @keydown.enter.prevent="lookupMember"
                           :disabled="!!memberData"
                           placeholder="Scan or type member barcode…"
                           class="flex-1 border border-gray-300 rounded-lg px-4 py-2.5 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-indigo-500 disabled:bg-gray-50">
                    <button @click="lookupMember" :disabled="!!memberData"
                            class="bg-gray-800 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-gray-700 disabled:opacity-40">
                        Lookup
                    </button>
                    <button @click="clearMember" x-show="memberData"
                            class="text-gray-400 hover:text-red-500 px-2">✕</button>
                </div>

                {{-- Member result --}}
                <div x-show="memberData" x-cloak class="mt-3 bg-green-50 border border-green-200 rounded-lg p-3">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-semibold text-green-800" x-text="memberData?.name"></p>
                            <p class="text-xs text-green-600" x-text="memberData?.active_subscription?.subscription?.name + ' · ' + (memberData?.active_subscription?.remaining_slots ?? '?') + ' slot(s) left'"></p>
                        </div>
                        <svg class="w-5 h-5 text-green-500" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"/>
                        </svg>
                    </div>
                    <div x-show="memberData?.has_pending_fine" class="mt-2 text-xs text-red-600 font-medium">
                        ⚠ Member has unpaid fines. Borrowing blocked.
                    </div>
                </div>

                <div x-show="memberError" x-text="memberError" class="mt-2 text-xs text-red-600"></div>
            </div>

            {{-- Step 2: Book barcode --}}
            <div class="bg-white rounded-xl border-2 p-5 transition-colors"
                 :class="bookData ? 'border-green-300' : 'border-gray-200'">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="font-semibold text-gray-800">
                        <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-indigo-100 text-indigo-700 text-xs font-bold mr-2">2</span>
                        Book Copy
                    </h3>
                    <button @click="toggleCamera('book')" type="button"
                            class="text-xs border border-gray-300 text-gray-600 px-3 py-1.5 rounded-lg hover:bg-gray-50">
                        Camera
                    </button>
                </div>

                <div id="book-qr-reader" x-show="activeCamera === 'book'" x-cloak class="mb-3 rounded-xl overflow-hidden"></div>

                <div class="flex gap-2">
                    <input type="text" x-model="bookBarcode"
                           @keydown.enter.prevent="lookupBook"
                           :disabled="!!bookData"
                           placeholder="Scan or type book copy barcode…"
                           class="flex-1 border border-gray-300 rounded-lg px-4 py-2.5 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-indigo-500 disabled:bg-gray-50">
                    <button @click="lookupBook" :disabled="!!bookData"
                            class="bg-gray-800 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-gray-700 disabled:opacity-40">
                        Lookup
                    </button>
                    <button @click="clearBook" x-show="bookData"
                            class="text-gray-400 hover:text-red-500 px-2">✕</button>
                </div>

                <div x-show="bookData" x-cloak class="mt-3 bg-green-50 border border-green-200 rounded-lg p-3">
                    <p class="text-sm font-semibold text-green-800" x-text="bookData?.book?.title"></p>
                    <p class="text-xs text-green-600" x-text="bookData?.book?.author + ' · ' + bookData?.barcode"></p>
                </div>
                <div x-show="bookError" x-text="bookError" class="mt-2 text-xs text-red-600"></div>
            </div>

            {{-- Issue button --}}
            <button @click="issueBook"
                    :disabled="!memberData || !bookData || issuing"
                    class="w-full bg-indigo-600 text-white py-3 rounded-xl text-sm font-semibold hover:bg-indigo-700 transition-colors disabled:opacity-40">
                <span x-show="!issuing">Issue Book</span>
                <span x-show="issuing">Issuing…</span>
            </button>
        </div>

        {{-- RETURN mode --}}
        <div x-show="mode === 'return'" x-cloak class="space-y-4">
            <div class="bg-white rounded-xl border-2 border-gray-200 p-5">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="font-semibold text-gray-800">Book Barcode</h3>
                    <button @click="toggleCamera('return')" type="button"
                            class="text-xs border border-gray-300 text-gray-600 px-3 py-1.5 rounded-lg hover:bg-gray-50">
                        Camera
                    </button>
                </div>

                <div id="return-qr-reader" x-show="activeCamera === 'return'" x-cloak class="mb-3 rounded-xl overflow-hidden"></div>

                <div class="flex gap-2">
                    <input type="text" x-model="returnBarcode"
                           @keydown.enter.prevent="returnBook"
                           placeholder="Scan or type book copy barcode…"
                           class="flex-1 border border-gray-300 rounded-lg px-4 py-2.5 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <button @click="returnBook" :disabled="returning"
                            class="bg-indigo-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-indigo-700 disabled:opacity-40">
                        Return
                    </button>
                </div>
            </div>
        </div>

        {{-- Result panel --}}
        <div x-show="result" x-cloak class="mt-4">
            <div :class="result?.success ? 'bg-green-50 border-green-300 text-green-800' : 'bg-red-50 border-red-300 text-red-700'"
                 class="border rounded-xl p-5">
                <p class="font-semibold text-sm" x-text="result?.message"></p>
                <template x-if="result?.data?.due_at">
                    <p class="text-xs mt-1">Due: <span x-text="result?.data?.due_at" class="font-mono font-semibold"></span></p>
                </template>
                <template x-if="result?.data?.fine">
                    <div class="mt-2 bg-amber-50 border border-amber-200 rounded-lg p-3">
                        <p class="text-xs font-semibold text-amber-800">Fine Generated</p>
                        <p class="text-xs text-amber-700 mt-0.5">
                            <span x-text="result?.data?.fine?.days_overdue"></span> days overdue ·
                            ₹<span x-text="result?.data?.fine?.payable_amount"></span>
                        </p>
                    </div>
                </template>
                <button @click="reset" class="mt-3 text-xs underline opacity-70 hover:opacity-100">Scan another</button>
            </div>
        </div>

    </div>

    @push('scripts')
        <script>
            function scanStation() {
                const token = document.querySelector('meta[name="csrf-token"]')?.content;
                const headers = {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': token,
                    'Accept': 'application/json',
                };

                return {
                    mode: 'issue',
                    activeCamera: null,
                    cameras: {},
                    memberBarcode: '', memberData: null, memberError: '',
                    bookBarcode:   '', bookData:   null, bookError:   '',
                    returnBarcode: '',
                    issuing: false, returning: false,
                    result: null,

                    async lookupMember() {
                        this.memberError = '';
                        if (!this.memberBarcode.trim()) return;
                        try {
                            const res  = await fetch(`/admin/api/lookup/member?barcode=${encodeURIComponent(this.memberBarcode)}`);
                            const data = await res.json();
                            if (data.success) {
                                this.memberData = data.data;
                            } else {
                                this.memberError = data.message;
                            }
                        } catch (e) {
                            this.memberError = "Failed to lookup member.";
                        }
                    },

                    async lookupBook() {
                        this.bookError = '';
                        if (!this.bookBarcode.trim()) return;
                        try {
                            const res  = await fetch(`/admin/api/lookup/book?barcode=${encodeURIComponent(this.bookBarcode)}`);
                            const data = await res.json();
                            if (data.success) {
                                this.bookData = data.data;
                                if (data.data.status !== 'available') {
                                    this.bookError = `Copy status is "${data.data.status}" — not available.`;
                                    this.bookData  = null;
                                }
                            } else {
                                this.bookError = data.message;
                            }
                        } catch (e) {
                            this.bookError = "Failed to lookup book.";
                        }
                    },

                    async issueBook() {
                        if (!this.memberData || !this.bookData) return;
                        this.issuing = true;
                        try {
                            const res = await fetch('/admin/transactions/issue', {
                                method: 'POST',
                                headers,
                                body: JSON.stringify({
                                    user_barcode: this.memberBarcode,
                                    book_barcode: this.bookBarcode,
                                }),
                            });
                            const data = await res.json();
                            this.result  = { success: data.success, message: data.message, data: data.data };
                        } catch (e) {
                            this.result = { success: false, message: "Server error during issuance." };
                        }
                        this.issuing = false;
                    },

                    async returnBook() {
                        if (!this.returnBarcode.trim()) return;
                        this.returning = true;
                        try {
                            const res = await fetch('/admin/transactions/return', {
                                method: 'POST',
                                headers,
                                body: JSON.stringify({ book_barcode: this.returnBarcode }),
                            });
                            const data   = await res.json();
                            this.result    = { success: data.success, message: data.message, data: data.data };
                        } catch (e) {
                            this.result = { success: false, message: "Server error during return." };
                        }
                        this.returning = false;
                    },

                    toggleCamera(target) {
                        if (this.activeCamera === target) {
                            this.stopCamera(target);
                            return;
                        }
                        
                        // Stop any other active camera
                        this.stopAllCameras();
                        
                        this.activeCamera = target;
                        const elementId   = target + '-qr-reader';
                        
                        this.$nextTick(() => {
                            const scanner = new Html5Qrcode(elementId);
                            this.cameras[target] = scanner;
                            
                            scanner.start(
                                { facingMode: 'environment' },
                                { fps: 10, qrbox: { width: 280, height: 140 } },
                                (code) => {
                                    if (target === 'member') { this.memberBarcode = code; this.stopCamera(target); this.lookupMember(); }
                                    if (target === 'book')   { this.bookBarcode   = code; this.stopCamera(target); this.lookupBook(); }
                                    if (target === 'return') { this.returnBarcode = code; this.stopCamera(target); this.returnBook(); }
                                },
                                (errorMessage) => { /* ignore soft errors */ }
                            ).catch(err => {
                                console.error(err);
                                let msg = "Camera access failed.";
                                if (!window.isSecureContext) {
                                    msg = "Camera access is restricted to secure contexts (HTTPS or localhost).";
                                } else if (err.name === 'NotAllowedError') {
                                    msg = "Camera permission was denied.";
                                } else if (err.name === 'NotFoundError') {
                                    msg = "No camera found on this device.";
                                }
                                alert(msg);
                                this.activeCamera = null;
                            });
                        });
                    },

                    stopCamera(target) {
                        if (this.cameras[target]) {
                            this.cameras[target].stop().catch(() => {});
                            delete this.cameras[target];
                        }
                        if (this.activeCamera === target) {
                            this.activeCamera = null;
                        }
                    },

                    stopAllCameras() {
                        Object.keys(this.cameras).forEach(key => this.stopCamera(key));
                        this.activeCamera = null;
                    },

                    clearMember() { this.memberData = null; this.memberBarcode = ''; this.memberError = ''; },
                    clearBook()   { this.bookData   = null; this.bookBarcode   = ''; this.bookError   = ''; },

                    reset() {
                        this.result = null;
                        this.clearMember(); this.clearBook();
                        this.returnBarcode = '';
                        this.stopAllCameras();
                    },
                };
            }
        </script>
    @endpush
@endsection
