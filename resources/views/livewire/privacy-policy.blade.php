<div class="font-poppins bg-[#f5f5f5] min-h-screen py-10">
    <section class="w-[90%] md:w-[80%] max-w-3xl mx-auto">

        <div class="bg-white rounded-xl border border-[#ece5df] p-6 md:p-10">
            <h1 class="text-2xl md:text-3xl font-semibold text-[#2b2019]">Kebijakan Privasi</h1>
            <p class="text-sm text-[#9d8f84] mt-2">Terakhir diperbarui: {{ $updatedAt }}</p>

            <p class="text-sm leading-7 text-[#4d3a2f] mt-6">
                Yara Footwear ("kami") mengoperasikan toko daring ini. Kebijakan ini menjelaskan bagaimana kami
                mengumpulkan, menggunakan, dan melindungi informasi pribadi Anda saat Anda mengunjungi situs,
                membuat akun, atau berbelanja bersama kami. Dengan menggunakan layanan kami, Anda menyetujui
                praktik yang dijelaskan di sini.
            </p>

            {{-- Daftar isi --}}
            <nav class="mt-6 rounded-xl bg-[#faf6f2] border border-[#ece5df] p-4" aria-label="Daftar isi">
                <p class="text-xs font-semibold tracking-wider text-[#8a5c44] mb-2">DAFTAR ISI</p>
                <ol class="list-decimal list-inside space-y-1 text-sm text-[#4d3a2f]">
                    @foreach ($sections as $i => $section)
                        <li>
                            <a href="#bagian-{{ $i + 1 }}" class="hover:text-[#8a5c44] hover:underline">
                                {{ $section['title'] }}
                            </a>
                        </li>
                    @endforeach
                    <li><a href="#kontak" class="hover:text-[#8a5c44] hover:underline">Kontak</a></li>
                </ol>
            </nav>

            @foreach ($sections as $i => $section)
                <div id="bagian-{{ $i + 1 }}" class="mt-8 scroll-mt-24">
                    <h2 class="text-lg font-semibold text-[#2b2019] mb-3">
                        {{ $i + 1 }}. {{ $section['title'] }}
                    </h2>

                    @foreach ($section['text'] ?? [] as $paragraph)
                        <p class="text-sm leading-7 text-[#4d3a2f] mb-3">{{ $paragraph }}</p>
                    @endforeach

                    @if (!empty($section['items']))
                        <ul class="list-disc pl-5 space-y-2 text-sm leading-7 text-[#4d3a2f] marker:text-[#c79375]">
                            @foreach ($section['items'] as $item)
                                <li>{{ $item }}</li>
                            @endforeach
                        </ul>
                    @endif

                    @if (!empty($section['text_after']))
                        <p class="text-sm leading-7 text-[#4d3a2f] mt-3">{{ $section['text_after'] }}</p>
                    @endif
                </div>
            @endforeach

            <div id="kontak" class="mt-8 scroll-mt-24">
                <h2 class="text-lg font-semibold text-[#2b2019] mb-3">Kontak</h2>
                <p class="text-sm leading-7 text-[#4d3a2f]">
                    Pertanyaan, keluhan, atau permintaan terkait data pribadi Anda dapat dikirim ke
                    <a href="mailto:{{ $email }}" class="font-medium text-[#8a5c44] hover:underline">{{ $email }}</a>.
                </p>
            </div>
        </div>

        <a href="{{ route('home') }}" class="inline-block mt-5 text-sm text-[#8a5c44] hover:underline">
            &larr; Kembali ke beranda
        </a>
    </section>
</div>