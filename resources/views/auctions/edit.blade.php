<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            경매 수정
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white rounded-lg shadow-sm p-6">
                <form method="POST" action="{{ route('auctions.update', $auction) }}" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    <!-- Title -->
                    <div class="mb-6">
                        <x-input-label for="title" value="제목" />
                        <x-text-input id="title" name="title" type="text" class="mt-1 block w-full" :value="old('title', $auction->title)" required />
                        <x-input-error :messages="$errors->get('title')" class="mt-2" />
                    </div>

                    <!-- Category -->
                    <div class="mb-6">
                        <x-input-label for="category_id" value="카테고리" />
                        <select id="category_id" name="category_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                            <option value="">카테고리를 선택하세요</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}" @selected(old('category_id', $auction->category_id) == $category->id)>
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('category_id')" class="mt-2" />
                    </div>

                    <!-- Description -->
                    <div class="mb-6">
                        <x-input-label for="description" value="상품 설명" />
                        <textarea id="description" name="description" rows="5" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>{{ old('description', $auction->description) }}</textarea>
                        <x-input-error :messages="$errors->get('description')" class="mt-2" />
                    </div>

                    <!-- Existing Images -->
                    @if($auction->images->isNotEmpty())
                        <div class="mb-4">
                            <x-input-label value="기존 이미지" />
                            <div class="mt-2 flex flex-wrap gap-3">
                                @foreach($auction->images->sortBy('sort_order') as $image)
                                    <div class="relative w-24 h-24 rounded-lg overflow-hidden border">
                                        <img src="{{ Storage::url($image->path) }}" alt="" class="w-full h-full object-cover">
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <!-- New Images -->
                    <div class="mb-6" x-data="imageUpload()">
                        <x-input-label for="images" value="새 이미지 추가" />
                        <input type="file" id="images" name="images[]" multiple accept="image/*"
                               @change="handleFiles($event)"
                               class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100" />
                        <p class="mt-1 text-sm text-gray-500">최대 2MB, 여러 이미지 업로드 가능</p>
                        <x-input-error :messages="$errors->get('images')" class="mt-2" />
                        <x-input-error :messages="$errors->get('images.*')" class="mt-2" />

                        <!-- Preview -->
                        <div class="mt-3 flex flex-wrap gap-3" x-show="previews.length > 0">
                            <template x-for="(preview, index) in previews" :key="index">
                                <div class="relative w-24 h-24 rounded-lg overflow-hidden border">
                                    <img :src="preview" class="w-full h-full object-cover">
                                    <button type="button" @click="removeImage(index)"
                                            class="absolute top-0 right-0 bg-red-500 text-white w-5 h-5 flex items-center justify-center text-xs rounded-bl">
                                        X
                                    </button>
                                </div>
                            </template>
                        </div>
                    </div>

                    <!-- Prices -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                        <div>
                            <x-input-label for="starting_price" value="시작 가격 (원)" />
                            <x-text-input id="starting_price" name="starting_price" type="number" class="mt-1 block w-full" :value="old('starting_price', $auction->starting_price)" min="1000" step="100" required />
                            <x-input-error :messages="$errors->get('starting_price')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="buy_now_price" value="즉시 구매가 (원)" />
                            <x-text-input id="buy_now_price" name="buy_now_price" type="number" class="mt-1 block w-full" :value="old('buy_now_price', $auction->buy_now_price)" min="0" step="100" />
                            <x-input-error :messages="$errors->get('buy_now_price')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="bid_increment" value="입찰 단위 (원)" />
                            <x-text-input id="bid_increment" name="bid_increment" type="number" class="mt-1 block w-full" :value="old('bid_increment', $auction->bid_increment)" min="100" step="100" required />
                            <x-input-error :messages="$errors->get('bid_increment')" class="mt-2" />
                        </div>
                    </div>

                    <!-- Dates -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                        <div>
                            <x-input-label for="starts_at" value="시작 시간" />
                            <x-text-input id="starts_at" name="starts_at" type="datetime-local" class="mt-1 block w-full" :value="old('starts_at', $auction->starts_at->format('Y-m-d\TH:i'))" required />
                            <x-input-error :messages="$errors->get('starts_at')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="ends_at" value="종료 시간" />
                            <x-text-input id="ends_at" name="ends_at" type="datetime-local" class="mt-1 block w-full" :value="old('ends_at', $auction->ends_at->format('Y-m-d\TH:i'))" required />
                            <x-input-error :messages="$errors->get('ends_at')" class="mt-2" />
                        </div>
                    </div>

                    <div class="flex justify-end gap-3">
                        <a href="{{ route('auctions.show', $auction) }}" class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50 transition">
                            취소
                        </a>
                        <x-primary-button>
                            경매 수정
                        </x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        function imageUpload() {
            return {
                previews: [],
                files: [],
                handleFiles(event) {
                    const newFiles = Array.from(event.target.files);
                    newFiles.forEach(file => {
                        this.files.push(file);
                        this.previews.push(URL.createObjectURL(file));
                    });
                },
                removeImage(index) {
                    URL.revokeObjectURL(this.previews[index]);
                    this.previews.splice(index, 1);
                    this.files.splice(index, 1);

                    const dt = new DataTransfer();
                    this.files.forEach(f => dt.items.add(f));
                    document.getElementById('images').files = dt.files;
                }
            };
        }
    </script>
    @endpush
</x-app-layout>
