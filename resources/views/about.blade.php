@extends('layouts.storefront')

@section('content')
    @php
        $journeyMilestones = [
            [
                'date' => '11 Juli 1972',
                'year' => '1972',
                'title' => 'Awal Industri Susu',
                'description' => 'CV Mirota KSM, Inc. resmi berdiri dan memulai langkahnya di bidang industri susu dengan semangat menghadirkan produk yang bermanfaat bagi masyarakat.',
                'image' => 'about/1972.webp',
                'alt' => 'Dokumentasi awal perjalanan Mirota KSM',
            ],
            [
                'date' => '15 November 1973',
                'year' => '1973',
                'title' => 'Resmi Menjadi PT Mirota KSM',
                'description' => 'Setelah memperoleh izin Penanaman Modal Dalam Negeri (PMDN) untuk industri farmasi, CV Mirota KSM, Inc. resmi berubah nama menjadi PT Mirota KSM.',
                'image' => 'about/gedungmirota.webp',
                'alt' => 'Gedung PT Mirota KSM',
            ],
        ];

        $products = [
            [
                'category' => 'Susu formula anak',
                'name' => 'Lactona Gold 3',
                'image' => 'produk/Lactona Gold 3.png',
                'description' => 'Lactona Gold 3+ adalah susu pertumbuhan bergizi untuk anak usia 3-12 tahun dengan Formula GENIUGO. Diperkaya kombinasi Omega 3, 
                Omega 6, DHA, tinggi protein, serat pangan, serta 13 vitamin dan 5 mineral untuk mendukung kecerdasan otak, kesehatan pencernaan, dan aktivitas harian anak.',
            ],
            [
                'category' => 'Ibu hamil & menyusui',
                'name' => 'Lactona Ibu',
                'image' => 'produk/Lactona Ibu Cokelat.png',
                'description' => "Lactona Ibu adalah susu bernutrisi yang diformulasikan khusus untuk membantu memenuhi kebutuhan gizi yang meningkat selama masa hamil dan 
                menyusui. Mengandung protein, asam folat, zat besi, tinggi kalsium, vitamin D, DHA, Omega-3, serta serat pangan (inulin/FOS) untuk membantu mencegah anemia, menjaga 
                kesehatan pencernaan, dan mendukung perkembangan otak janin maupun bayi",
            ],
            [
                'category' => 'Dewasa & lansia',
                'name' => 'Lactona Skim',
                'image' => 'produk/Lactona Skim.png',
                'description' => 'Lactona Skim adalah susu bubuk yang telah dihilangkan sebagian besar lemaknya sehingga rendah kalori (0% lemak dan bebas kolesterol). Dilengkapi 9 
                gram protein per sajian, tinggi kalsium, serta 10 vitamin dan 4 mineral untuk membantu menjaga kepadatan tulang, massa otot, dan stamina. Aman dikonsumsi oleh pelaku 
                diet rendah lemak, penyandang diabetes, penderita kolesterol tinggi, maupun dalam masa pemulihan.',
            ],
        ];

        $heroImage = asset('storage/images/hero-model.jpg');
    @endphp

    <div class="overflow-hidden bg-gray-50">
        <!-- <section class="relative w-full h-[700px] bg-brand-teal flex items-center bg-cover bg-center"
        style="background-image: url('{{ $heroImage }}');">
            <div class="absolute inset-0 bg-gradient-to-r from-brand-dark/90 via-brand-teal/60 to-transparent"></div>
            <div class="absolute -right-8 -top-20 h-72 w-72 rounded-full border border-white/10"></div>
                <div class="relative z-10 px-12 md:px-24 max-w-3xl text-white">
                    <span class="text-sm tracking-[0.2em] uppercase opacity-90 mb-4 block">Kualitas</span>
                    <h2 class="w-full text-6xl font-serif mb-6">
                        Nutrisi untuk menemani setiap perjalanan hidup.
                    </h2>
                    <p class="text-sm opacity-90 mb-10 max-w-md leading-relaxed">
                        Berkenalan lebih dekat dengan PT Mirota KSM dan Lactona, pilihan produk nutrisi untuk keluarga di berbagai tahap kehidupan.
                    </p>
                    
                    <div class="mt-8 flex flex-wrap gap-3">
                        <a href="#perjalanan" class="inline-flex items-center justify-center rounded-full bg-white px-6 py-3 text-sm font-bold text-brand-dark transition hover:bg-brand-light">
                            Kenali Perjalanan Kami
                        </a>
                        <a href="#produk-kami" class="inline-flex items-center justify-center rounded-full border border-white/50 px-6 py-3 text-sm font-semibold text-white transition hover:bg-white/10">
                            Lihat Produk
                        </a>
                    </div>
                </div>

                <div class="relative mx-auto flex w-full max-w-xl items-end justify-center md:min-h-[390px]">
                    <div class="absolute bottom-4 h-64 w-64 rounded-full bg-white/10 sm:h-80 sm:w-80"></div>
                    <img
                        src="{{ asset('hero-image.webp') }}"
                        alt="Keluarga menikmati waktu bersama"
                        class="relative z-10 max-h-[360px] w-full object-contain object-bottom sm:max-h-[420px]"
                    >
                    <div class="absolute bottom-5 left-2 z-20 hidden rounded-2xl bg-white px-5 py-4 text-brand-dark shadow-lg sm:block md:left-0">
                        <p class="text-xs font-semibold uppercase tracking-wider text-brand-teal">Lactona Mart</p>
                        <p class="mt-1 text-sm font-bold">Pilihan nutrisi keluarga</p>
                    </div>
                </div>
            </div>
        </section> -->
        
        <section id="perjalanan" class="scroll-mt-24 overflow-hidden bg-[#f5f9ff] px-6 py-16 sm:px-8 sm:py-20 lg:px-12">
            <div class="mx-auto max-w-7xl">

                {{-- Heading --}}
                <div class="mx-auto max-w-3xl text-center">
                    <span class="text-xs font-bold uppercase tracking-[0.2em] text-brand-teal">
                        Perjalanan Perusahaan
                    </span>

                    <h2 class="mt-4 font-serif text-3xl font-semibold text-gray-900 sm:text-4xl">
                        Tumbuh bersama kebutuhan nutrisi masyarakat
                    </h2>

                    <p class="mt-5 text-sm leading-7 text-gray-600 sm:text-base">
                        PT Mirota KSM telah melalui perjalanan panjang untuk menghadirkan
                        produk nutrisi berkualitas bagi keluarga Indonesia.
                    </p>
                </div>

                {{-- Timeline horizontal --}}
                <div class="relative mt-14">

                    {{-- Background dekoratif --}}
                    <div class="pointer-events-none absolute -left-16 top-0 hidden h-56 w-56 rounded-full bg-blue-100/60 blur-3xl lg:block"></div>
                    <div class="pointer-events-none absolute -right-16 bottom-0 hidden h-56 w-56 rounded-full bg-blue-100/60 blur-3xl lg:block"></div>

                    <div class="relative grid items-center gap-7 md:grid-cols-[1fr_52px_minmax(0,1.2fr)_30px_minmax(0,1.2fr)_52px_1fr] md:gap-2">

                        {{-- Foto 1972 --}}
                        <div class="relative z-10 flex h-48 mr-[-23px] flex-1 items-end justify-center sm:h-60">

                        <div class="absolute -left-10 top-20 z-0 h-52 w-64 -translate-y-1/2 rotate-[40deg]
                                    rounded-[42%_58%_48%_52%] bg-[#d4e6fa] sm:h-56 sm:w-72">
                        </div>
                            <div class="overflow-hidden mb-5 rounded-[10px] border-[1px] shadow-lg
                                        [transform:perspective(800px)_rotateY(18deg)]
                                        transition duration-500
                                        hover:[transform:perspective(800px)_rotateY(0deg)_rotate(0deg)]">
                                <img
                                    src="{{ asset($journeyMilestones[0]['image']) }}"
                                    alt="{{ $journeyMilestones[0]['alt'] }}"
                                    class="h-52 w-full object-cover sm:h-56"
                                    loading="lazy"
                                >
                            </div>
                        </div>

                        {{-- Ikon milestone 1972 --}}
                        <div class="hidden justify-center md:col-start-2 md:flex">
                            <div class="flex h-12 w-12 items-center justify-center rounded-full bg-brand-dark text-white shadow-lg ring-4 ring-white">
                                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M5 21V9l7-5 7 5v12M9 21v-6h6v6M9 10h.01M15 10h.01" />
                                </svg>
                            </div>
                        </div>

                        {{-- Kartu 1972 --}}
                        <article class="relative flex h-full min-h-[250px] flex-col justify-center rounded-2xl border border-blue-50 bg-white p-6 shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-lg md:col-start-3">
                            <span class="inline-flex rounded-full bg-blue-100 px-3 py-1 text-xs font-bold text-brand-dark">
                                {{ $journeyMilestones[0]['date'] }}
                            </span>

                            <h3 class="mt-3 text-lg font-bold leading-snug text-brand-dark">
                                {{ $journeyMilestones[0]['title'] }}
                            </h3>

                            <p class="mt-3 text-xs leading-6 text-gray-600 sm:text-sm">
                                {{ $journeyMilestones[0]['description'] }}
                            </p>
                        </article>

                        {{-- Titik penghubung tengah --}}
                        <div class="relative hidden items-center justify-center md:col-start-4 md:flex
                            before:absolute before:right-1/2 before:top-1/2
                            before:h-px before:w-[calc(50%+8px)] before:-translate-y-1/2
                            before:bg-brand-teal/50 before:content-['']
                            after:absolute after:left-1/2 after:top-1/2
                            after:h-px after:w-[calc(50%+8px)] after:-translate-y-1/2
                            after:bg-brand-teal/50 after:content-['']">

                            <div class="relative z-10 h-3 w-3 rounded-full border-[3px] border-brand-dark bg-white"></div>

                        </div>

                        {{-- Kartu 1973 --}}
                        <article class="relative flex h-full min-h-[250px] flex-col justify-center rounded-2xl border border-blue-50 bg-white p-6 shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-lg md:col-start-5">
                            <span class="inline-flex rounded-full bg-blue-100 px-3 py-1 text-xs font-bold text-brand-dark">
                                {{ $journeyMilestones[1]['date'] }}
                            </span>

                            <h3 class="mt-3 text-lg font-bold leading-snug text-brand-dark">
                                {{ $journeyMilestones[1]['title'] }}
                            </h3>

                            <p class="mt-3 text-xs leading-6 text-gray-600 sm:text-sm">
                                {{ $journeyMilestones[1]['description'] }}
                            </p>
                        </article>

                        {{-- Ikon milestone 1973 --}}
                        <div class="hidden justify-center md:col-start-6 md:flex">
                            <div class="flex h-12 w-12 items-center justify-center rounded-full bg-brand-dark text-white shadow-lg ring-4 ring-white">
                                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                                    <circle cx="12" cy="8" r="5" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.5 12-1 9 4.5-2.5 4.5 2.5-1-9M10 8l1.3 1.3L14 6.5" />
                                </svg>
                            </div>
                        </div>

                        {{-- Foto 1973 --}}
                        <div class="relative z-10 flex h-48 flex-1 items-end justify-center sm:h-60">
                            <div class="absolute -left-10 top-10 z-0 h-32 w-34 -translate-y-1/2 rotate-[5deg] 
                                    rounded-[42%_58%_48%_52%] bg-[#ebf4ff] sm:h-56 sm:w-72">
                            </div>

                            <div class="absolute border-[1px] border-[#daeafc] -right-20 top-20 z-0 h-52 w-64 -translate-y-1/2 rotate-[-50deg]
                                    rounded-[42%_58%_48%_52%] bg-[#dfedfc] sm:h-56 sm:w-72">
                            </div>

                            <div class="overflow-hidden mb-5 rounded-[10px] border-[1px] shadow-lg
                                        [transform:perspective(800px)_rotateY(-18deg)]
                                        transition duration-500
                                        hover:[transform:perspective(800px)_rotateY(0deg)_rotate(0deg)]">
                                <img
                                    src="{{ asset($journeyMilestones[1]['image']) }}"
                                    alt="{{ $journeyMilestones[1]['alt'] }}"
                                    class="h-52 w-full object-cover sm:h-56"
                                    loading="lazy"
                                >
                            </div>
                        </div>

                    </div>
                </div>

                {{-- Komitmen perusahaan --}}
                <div class="mt-20 flex flex-col gap-4 rounded-2xl bg-brand-light/70 p-6 sm:flex-row sm:items-center sm:gap-5 sm:p-8">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-white text-brand-dark">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                d="M12 3.75 14.5 9l5.75.75-4.25 4 .95 5.75L12 16.75l-4.95 2.75L8 13.75l-4.25-4L9.5 9 12 3.75Z" />
                        </svg>
                    </div>

                    <p class="text-sm leading-7 text-gray-700 sm:text-base">
                        <span class="font-bold text-brand-dark">Komitmen kami:</span>
                        terus menghadirkan produk yang bermutu tinggi, inovatif,
                        aman dikonsumsi, dan bermanfaat bagi masyarakat.
                    </p>
                </div>

            </div>
        </section>

        <section id="produk-kami" class="scroll-mt-24 bg-white px-4 py-16 sm:px-8 sm:py-20 lg:px-12">
            <div class="mx-auto max-w-7xl">
                <div class="relative overflow-hidden rounded-3xl border border-blue-100 bg-gradient-to-br from-[#edf5ff] via-[#e8f3ff] to-[#d8ebff] px-6 py-10 shadow-sm sm:px-10 lg:px-12">

                    {{-- Dekorasi background --}}
                    <div class="pointer-events-none absolute -right-16 -top-20 h-64 w-64 rounded-full bg-white/40 blur-2xl"></div>
                    <div class="pointer-events-none absolute -bottom-20 -left-16 h-56 w-56 rounded-full bg-blue-200/30 blur-2xl"></div>

                    <div class="relative grid items-center gap-10 lg:grid-cols-[0.95fr_1.05fr] lg:gap-8">

                        {{-- KONTEN KIRI --}}
                        <div class="relative z-10">
                            <h2 class="mt-5 max-w-xl font-serif text-3xl font-bold leading-tight text-brand-dark sm:text-4xl">
                                Lactona, Nutrisi Terbaik untuk Keluarga
                            </h2>

                            <p class="mt-4 max-w-xl text-sm leading-6 text-gray-700 sm:text-base">
                                Lactona hadir sebagai pilihan nutrisi berkualitas untuk mendukung tumbuh kembang anak, kesehatan ibu hamil dan menyusui, serta menjaga kesehatan di usia lanjut.
                            </p>

                            {{-- Kategori produk --}}
                            <div class="mt-7 grid grid-cols-3 gap-3 sm:gap-5">

                                <div class="flex flex-col items-center text-center">
                                    <div class="flex h-[60px] items-center justify-center">
                                        <img
                                            src="{{ asset('about/anak.webp') }}"
                                            alt="anak"
                                            class="h-full max-w-full object-contain drop-shadow-xl"
                                            loading="lazy"
                                        >
                                    </div>
                                    <p class="mt-2 text-xs font-bold leading-5 text-brand-dark sm:text-sm">
                                        Susu Formula Anak
                                    </p>
                                </div>

                                <div class="flex flex-col items-center text-center">
                                    <div class="flex h-[60px] items-center justify-center">
                                        <img
                                            src="{{ asset('about/ibuhamil.webp') }}"
                                            alt="ibu hamil"
                                            class="h-full max-w-full object-contain drop-shadow-xl"
                                            loading="lazy"
                                        >
                                    </div>
                                    <p class="mt-2 text-xs font-bold leading-5 text-brand-dark sm:text-sm">
                                        Nutrisi Ibu Hamil & Menyusui
                                    </p>
                                </div>

                                <div class="flex flex-col items-center text-center">
                                    <div class="flex h-[60px] items-center justify-center">
                                        <img
                                            src="{{ asset('about/lansia.webp') }}"
                                            alt="lansia"
                                            class="h-full max-w-full object-contain drop-shadow-xl"
                                            loading="lazy"
                                        >
                                    </div>
                                    <p class="mt-2 text-xs font-bold leading-5 text-brand-dark sm:text-sm">
                                        Nutrisi Lansia
                                    </p>
                                </div>

                            </div>

                            <a href="{{ route('products.public') }}"
                            class="mt-7 inline-flex items-center gap-2 rounded-full bg-brand-dark px-5 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-brand-teal">
                                Jelajahi Semua Produk
                                <span aria-hidden="true">&rarr;</span>
                            </a>
                        </div>

                        {{-- PRODUK KANAN --}}
                        <div class="relative flex min-h-[280px] items-end justify-center gap-1 sm:gap-4 lg:col-start-2 lg:row-start-1 lg:ml-[-20px] lg:min-h-[340px]">

                            <div class="absolute bottom-4 left-1/2 h-52 w-52 -translate-x-1/2 rounded-full bg-white/40 sm:h-64 sm:w-64"></div>

                            <div class="relative z-20 flex h-64 flex-1 items-end justify-center sm:h-80">
                                <img
                                    src="{{ asset('about/3produk.webp') }}"
                                    alt="produk3"
                                    class="h-full max-w-full object-contain drop-shadow-xl transition duration-500 hover:-translate-y-2"
                                    loading="lazy"
                                >
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex flex-col gap-5 mt-20 sm:flex-row sm:items-end sm:justify-between">
                    <div class="max-w-2xl">
                        <span class="text-xs font-bold uppercase text-brand-dark">Mengenal Produk Kami</span>
                        <p class="mt-4 text-base leading-7 text-gray-600">
                            Mulai dari dukungan tumbuh kembang, pemenuhan gizi harian, hingga pilihan rendah lemak, lihat koleksi lengkap produk Lactona yang siap Anda dapatkan di Lactona Mart.
                        </p>
                    </div>
                    <!-- <a href="{{ route('products.public') }}" class="inline-flex w-fit items-center gap-2 text-sm font-bold text-brand-dark transition hover:text-brand-teal">
                        Jelajahi semua produk
                        <span aria-hidden="true">&rarr;</span>
                    </a> -->
                </div>

                <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($products as $product)
                        <article class="group overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm transition hover:-translate-y-1 hover:shadow-lg">
                            <div class="flex h-72 items-center justify-center bg-brand-light/50 p-8 sm:h-80">
                                <img
                                    src="{{ asset($product['image']) }}"
                                    alt="{{ $product['name'] }}"
                                    loading="lazy"
                                    class="h-full w-full object-contain transition duration-300 group-hover:scale-105"
                                >
                            </div>
                            <div class="p-6">
                                <span class="inline-flex rounded-full bg-brand-light px-3 py-1 text-xs font-semibold text-brand-dark">
                                    {{ $product['category'] }}
                                </span>
                                <h3 class="mt-4 text-xl font-bold text-gray-900">{{ $product['name'] }}</h3>
                                <p class="mt-2 text-sm leading-6 text-gray-600">{{ $product['description'] }}</p>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

    </div>
@endsection
