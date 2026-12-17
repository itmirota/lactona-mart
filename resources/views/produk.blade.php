@extends('layouts.storefront')

@section('content')
@php
    $heroImage = asset('storage/images/hero-model.jpg');
@endphp

    <section
        class="relative w-full h-[700px] bg-brand-teal flex items-center bg-cover bg-center"
        style="background-image: url('{{ $heroImage }}');"
    >
        <!-- Overlay Gradasi -->
        <div class="absolute inset-0 bg-gradient-to-r from-brand-dark/90 via-brand-teal/60 to-transparent"></div>
        
        <div class="relative z-10 px-12 md:px-24 max-w-3xl text-white">
            <h2 class="w-full text-6xl font-serif mb-6">
                Memenuhi nutrisi keluarga, mulai dari ibu hamil hingga lansia  
            </h2>
            <p class="text-sm opacity-90 mb-10 max-w-md leading-relaxed">
                siap membantu pemenuhan gizi dan nutrisi keluarga, mulai dari lactona ibu untuk ibu hamil, hingga prolansa untuk lansia.
            </p>
            
            <div class="flex items-center space-x-6">
                <a href="#produk-kami" class="bg-brand-dark hover:bg-brand-teal border border-brand-teal transition-colors text-white px-8 py-3 rounded-full text-sm font-bold tracking-wider flex items-center">
                    Produk kami<span class="ml-2">&rarr;</span>
                </a>
            </div>
        </div>
    </section>

    <!-- Our Products -->
    <section id="produk-kami" class="max-w-6xl mx-auto px-8 py-20">
        <div class="flex justify-center items-center mb-8 border-b border-gray-200 pb-4">
            <h3 class="text-xl font-serif font-bold text-gray-800 uppercase tracking-wider">Our Products</h3>
        </div>

        
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8">

            @forelse ($products as $product)

                <div class="group">

                    {{-- Gambar Produk --}}
                    <div class="{{ $loop->even ? 'bg-gray-100' : 'bg-brand-light' }} relative aspect-[4/5] flex items-center justify-center p-6 mb-4 overflow-hidden">

                        @if ($product->image)
                            <img
                                src="{{ $product->image_url }}"
                                alt="{{ $product->name }}"
                                class="w-full h-full object-contain transition-transform duration-300 group-hover:scale-105"
                            >
                        @else
                            <span class="text-sm text-gray-400">
                                Gambar belum tersedia
                            </span>
                        @endif

                    </div>

                    {{-- Nama Produk --}}
                    <h4 class="text-sm font-medium text-gray-800 mb-1 leading-snug">
                        {{ $product->name }}
                    </h4>

                    {{-- Harga produk: ambil harga SKU aktif termurah dan terapkan diskon produk yang memang berlaku pada SKU tersebut. --}}
                    @php
                        $cardDiscount = $product->currentDiscounts
                            ->first(fn ($discount) => $discount->promotion_type === 'product');

                        $cardPriceOptions = $product->skus
                            ->where('is_active', true)
                            ->where('stock', '>', 0)
                            ->map(function ($sku) use ($cardDiscount) {
                                $discountApplies = $cardDiscount && $cardDiscount->appliesToSku($sku);

                                return [
                                    'original' => (int) $sku->price,
                                    'price' => $discountApplies
                                        ? (int) $cardDiscount->discountedPriceForSku($sku)
                                        : (int) $sku->price,
                                    'discounted' => (bool) $discountApplies,
                                ];
                            })
                            ->sortBy('price')
                            ->first();

                        $cardOriginalPrice = $cardPriceOptions['original'] ?? (int) $product->price;
                        $cardFinalPrice = $cardPriceOptions['price'] ?? (int) $product->price;
                        $showCardDiscount = ($cardPriceOptions['discounted'] ?? false)
                            && $cardFinalPrice < $cardOriginalPrice;
                    @endphp

                    <div class="mb-4 min-h-12">
                        @if ($showCardDiscount)
                            <span class="mb-1 inline-flex rounded-full bg-rose-50 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-rose-700">
                                {{ $cardDiscount->promotion_name }}
                            </span>
                            <div class="flex flex-wrap items-baseline gap-x-2">
                                <span class="text-xs font-medium text-gray-400 line-through">Rp {{ number_format($cardOriginalPrice, 0, ',', '.') }}</span>
                                <span class="text-lg font-bold text-rose-700">Rp {{ number_format($cardFinalPrice, 0, ',', '.') }}</span>
                            </div>
                        @else
                            <p class="text-lg font-bold text-gray-900">
                                Rp {{ number_format($cardFinalPrice, 0, ',', '.') }}
                            </p>
                        @endif
                    </div>

                    {{-- Detail Produk --}}
                    <div class="flex space-x-2">
                        <a
                            href="{{ route('detail', $product) }}"
                            class="text-center flex-1 bg-brand-dark hover:bg-brand-teal text-white text-xs font-bold py-2.5 rounded transition-colors uppercase tracking-wide"
                        >
                            Lihat Detail &gt;
                        </a>
                    </div>

                </div>

            @empty

                <div class="col-span-full text-center py-12">
                    <p class="text-gray-500">
                        Belum ada produk yang tersedia.
                    </p>
                </div>

            @endforelse

        </div>

        @if(isset($products) && method_exists($products, 'links'))
            <div class="mt-12">
                {{ $products->links() }}
            </div>
        @endif
    </section>

    @php
        $faqWhatsappNumber = preg_replace('/\D+/', '', (string) config('services.whatsapp.admin_number')) ?? '';

        if (str_starts_with($faqWhatsappNumber, '0')) {
            $faqWhatsappNumber = '62'.substr($faqWhatsappNumber, 1);
        }

        $faqWhatsappMessage = rawurlencode('Halo Admin Lactona Mart, saya ingin bertanya tentang produk.');
    @endphp

    <section id="faq" aria-labelledby="faq-title" class="relative isolate scroll-mt-24 overflow-hidden bg-[#f3f8fc] py-16 sm:py-20 lg:py-24">
        <div aria-hidden="true" class="pointer-events-none absolute -right-28 -top-28 h-80 w-80 rounded-full bg-brand-teal/10 blur-3xl"></div>
        <div aria-hidden="true" class="pointer-events-none absolute -bottom-36 -left-24 h-80 w-80 rounded-full bg-brand-dark/5 blur-3xl"></div>

        <div class="relative mx-auto grid max-w-7xl items-start gap-10 px-4 sm:px-6 lg:grid-cols-[0.82fr_1.18fr] lg:gap-14 lg:px-8">
            <div class="lg:sticky lg:top-28">
                <div class="inline-flex items-center gap-2 rounded-full border border-brand-dark/10 bg-white/80 px-4 py-2 text-xs font-bold uppercase tracking-[0.16em] text-brand-dark shadow-sm">
                    <span aria-hidden="true" class="flex h-5 w-5 items-center justify-center rounded-full bg-brand-light text-sm leading-none">?</span>
                    Bantuan &amp; informasi
                </div>

                <h2 id="faq-title" class="mt-5 max-w-xl text-3xl font-bold leading-tight text-brand-dark sm:text-4xl lg:text-[2.8rem]">
                    Belanja lebih nyaman, semua yang ingin Anda tahu.
                </h2>
                <p class="mt-4 max-w-lg text-sm leading-7 text-slate-600 sm:text-base">
                    Temukan informasi seputar pilihan produk, pemesanan, dan pengiriman di Lactona Mart.
                </p>

                <div id="faq-contact" class="mt-8 scroll-mt-24 overflow-hidden rounded-3xl bg-brand-dark p-6 text-white shadow-xl shadow-brand-dark/15 sm:p-7">
                    <div class="flex items-start gap-4">
                        <span aria-hidden="true" class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/10 text-xl font-semibold text-white">L</span>
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-white/70">Butuh bantuan langsung?</p>
                            <h3 class="mt-1 text-lg font-bold leading-snug">Kami siap membantu Anda.</h3>
                        </div>
                    </div>

                    <p class="mt-4 text-sm leading-6 text-white/80">
                        Tanyakan produk atau pesanan Anda kepada tim Lactona Mart melalui WhatsApp.
                    </p>

                    @if($faqWhatsappNumber !== '')
                        <a
                            href="https://wa.me/{{ $faqWhatsappNumber }}?text={{ $faqWhatsappMessage }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="mt-6 inline-flex w-full items-center justify-center gap-2.5 rounded-xl bg-[#25D366] px-5 py-3.5 text-sm font-bold text-[#073b24] shadow-sm transition hover:bg-[#4be080] focus:outline-none focus:ring-2 focus:ring-white focus:ring-offset-2 focus:ring-offset-brand-dark sm:w-auto"
                        >
                            <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M20.5 3.5A11.84 11.84 0 0 0 12.06 0C5.51 0 .18 5.32.18 11.87c0 2.1.55 4.15 1.6 5.96L.08 24l6.32-1.66a11.88 11.88 0 0 0 5.65 1.44h.01c6.55 0 11.88-5.32 11.88-11.87 0-3.17-1.24-6.15-3.44-8.41ZM12.06 21.76h-.01a9.87 9.87 0 0 1-5.03-1.38l-.36-.21-3.75.99 1-3.66-.24-.38a9.84 9.84 0 0 1-1.51-5.25c0-5.46 4.44-9.9 9.91-9.9 2.64 0 5.12 1.03 6.98 2.9a9.83 9.83 0 0 1 2.9 7c0 5.46-4.44 9.89-9.9 9.89Zm5.43-7.41c-.3-.15-1.77-.88-2.05-.98-.27-.1-.47-.15-.67.15-.2.3-.77.98-.94 1.18-.17.2-.35.22-.65.08-.3-.15-1.26-.46-2.4-1.47-.88-.79-1.47-1.77-1.64-2.07-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.18.2-.3.3-.5.1-.2.05-.38-.03-.53-.08-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.53.08-.8.38-.27.3-1.05 1.03-1.05 2.5 0 1.48 1.08 2.9 1.23 3.1.15.2 2.13 3.25 5.16 4.56.72.31 1.28.5 1.72.64.72.23 1.38.2 1.9.12.58-.09 1.77-.73 2.02-1.43.25-.7.25-1.3.18-1.42-.08-.13-.28-.2-.58-.35Z" />
                            </svg>
                            Chat WhatsApp admin
                        </a>
                    @else
                        <p class="mt-5 text-sm font-medium text-white/75">WhatsApp admin belum tersedia saat ini.</p>
                    @endif
                </div>
            </div>

            <div class="rounded-3xl border border-slate-200/80 bg-white p-3 shadow-[0_24px_70px_rgba(17,99,170,0.08)] sm:p-5">
                <div class="flex items-center justify-between gap-4 px-3 pb-3 pt-2 sm:px-4 sm:pb-4">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.16em] text-brand-dark">FAQ</p>
                        <h3 class="mt-1 text-lg font-bold text-slate-900 sm:text-xl">Pertanyaan yang sering diajukan</h3>
                    </div>
                    <span class="hidden rounded-full bg-brand-light px-3 py-1.5 text-xs font-semibold text-brand-dark sm:inline-flex">Lactona Mart</span>
                </div>

                <div class="divide-y divide-slate-100">
                    <details open class="group rounded-2xl px-3 py-1 transition-colors sm:px-4">
                        <summary class="flex cursor-pointer list-none items-center gap-3 py-4 text-left [&::-webkit-details-marker]:hidden">
                            <span aria-hidden="true" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-brand-light text-sm font-bold text-brand-dark">01</span>
                            <span class="flex-1 text-sm font-semibold leading-6 text-slate-800 sm:text-base">Bagaimana cara memesan produk di Lactona Mart?</span>
                            <span aria-hidden="true" class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-slate-50 text-lg font-medium text-brand-dark transition-transform duration-200 group-open:rotate-45">+</span>
                        </summary>
                        <p class="pb-5 pl-12 pr-2 text-sm leading-7 text-slate-600 sm:pl-12">
                            Pilih produk dan varian yang tersedia, lalu tambahkan ke keranjang. Lengkapi nama, nomor WhatsApp, dan alamat pada proses pemesanan. Ringkasan pesanan akan disiapkan untuk Anda kirim ke admin melalui WhatsApp.
                        </p>
                    </details>

                    <details class="group rounded-2xl px-3 py-1 transition-colors sm:px-4">
                        <summary class="flex cursor-pointer list-none items-center gap-3 py-4 text-left [&::-webkit-details-marker]:hidden">
                            <span aria-hidden="true" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-brand-light text-sm font-bold text-brand-dark">02</span>
                            <span class="flex-1 text-sm font-semibold leading-6 text-slate-800 sm:text-base">Apakah saya bisa memilih rasa atau ukuran produk?</span>
                            <span aria-hidden="true" class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-slate-50 text-lg font-medium text-brand-dark transition-transform duration-200 group-open:rotate-45">+</span>
                        </summary>
                        <p class="pb-5 pl-12 pr-2 text-sm leading-7 text-slate-600 sm:pl-12">
                            Bisa, selama varian tersebut tersedia. Buka detail produk untuk melihat pilihan rasa atau ukuran, lalu pilih varian sebelum memasukkannya ke keranjang.
                        </p>
                    </details>

                    <details class="group rounded-2xl px-3 py-1 transition-colors sm:px-4">
                        <summary class="flex cursor-pointer list-none items-center gap-3 py-4 text-left [&::-webkit-details-marker]:hidden">
                            <span aria-hidden="true" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-brand-light text-sm font-bold text-brand-dark">03</span>
                            <span class="flex-1 text-sm font-semibold leading-6 text-slate-800 sm:text-base">Bagaimana cara mengetahui ongkos kirim?</span>
                            <span aria-hidden="true" class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-slate-50 text-lg font-medium text-brand-dark transition-transform duration-200 group-open:rotate-45">+</span>
                        </summary>
                        <p class="pb-5 pl-12 pr-2 text-sm leading-7 text-slate-600 sm:pl-12">
                            Masukkan lokasi tujuan di keranjang untuk melihat pilihan layanan dan estimasi ongkir yang tersedia. Jika estimasi belum muncul, admin akan membantu mengonfirmasi ongkir melalui WhatsApp.
                        </p>
                    </details>

                    <details class="group rounded-2xl px-3 py-1 transition-colors sm:px-4">
                        <summary class="flex cursor-pointer list-none items-center gap-3 py-4 text-left [&::-webkit-details-marker]:hidden">
                            <span aria-hidden="true" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-brand-light text-sm font-bold text-brand-dark">04</span>
                            <span class="flex-1 text-sm font-semibold leading-6 text-slate-800 sm:text-base">Bagaimana proses konfirmasi dan pembayaran?</span>
                            <span aria-hidden="true" class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-slate-50 text-lg font-medium text-brand-dark transition-transform duration-200 group-open:rotate-45">+</span>
                        </summary>
                        <p class="pb-5 pl-12 pr-2 text-sm leading-7 text-slate-600 sm:pl-12">
                            Setelah data pesanan dilengkapi, WhatsApp akan terbuka dengan ringkasan pesanan. Kirim pesan tersebut kepada admin untuk konfirmasi; informasi pembayaran akan disampaikan oleh admin.
                        </p>
                    </details>

                    <details class="group rounded-2xl px-3 py-1 transition-colors sm:px-4">
                        <summary class="flex cursor-pointer list-none items-center gap-3 py-4 text-left [&::-webkit-details-marker]:hidden">
                            <span aria-hidden="true" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-brand-light text-sm font-bold text-brand-dark">05</span>
                            <span class="flex-1 text-sm font-semibold leading-6 text-slate-800 sm:text-base">Bagaimana jika saya punya pertanyaan tentang produk?</span>
                            <span aria-hidden="true" class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-slate-50 text-lg font-medium text-brand-dark transition-transform duration-200 group-open:rotate-45">+</span>
                        </summary>
                        <p class="pb-5 pl-12 pr-2 text-sm leading-7 text-slate-600 sm:pl-12">
                            Baca informasi pada detail produk atau hubungi admin Lactona Mart melalui WhatsApp. Sertakan nama produk yang ingin Anda tanyakan agar tim kami dapat membantu dengan lebih mudah.
                        </p>
                    </details>
                </div>
            </div>
        </div>
    </section>
@endsection
