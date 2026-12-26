<?php

namespace App\Livewire;

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Kebijakan Privasi – Yara Footwear')]
class PrivacyPolicy extends Component
{
    public function render()
    {
        return view('livewire.privacy-policy', [
            'updatedAt' => '13 Desember 2026',
            'email'     => 'hello@yarafootwear.com',
            'sections'  => $this->sections(),
        ]);
    }

    protected function sections(): array
    {
        return [
            [
                'title' => 'Informasi pribadi yang kami kumpulkan',
                'text'  => ['Saat Anda berbelanja atau menggunakan akun di Yara Footwear, kami dapat mengumpulkan:'],
                'items' => [
                    'Data kontak: nama, alamat email, nomor telepon, alamat lengkap, serta kecamatan dan kode pos tujuan pengiriman.',
                    'Data akun: email, nama, dan kata sandi (disimpan dalam bentuk hash, bukan teks asli).',
                    'Data transaksi: produk, ukuran, warna, jumlah, kode promo, total tagihan, kurir dan layanan pengiriman, status pembayaran, status pengiriman, dan nomor resi.',
                    'Data pembayaran: pembayaran diproses oleh Midtrans. Kami tidak menyimpan nomor kartu atau detail rekening Anda; kami hanya menerima status dan metode pembayaran.',
                    'Data aktivitas: isi keranjang dan produk yang Anda simpan ke wishlist.',
                    'Komunikasi: pesan yang Anda kirim kepada kami, misalnya pertanyaan tentang pesanan.',
                    'Data perangkat dan penggunaan: alamat IP, jenis peramban, dan cookie sesi yang diperlukan agar situs berfungsi.',
                ],
            ],
            [
                'title' => 'Sumber informasi',
                'items' => [
                    'Langsung dari Anda, saat mendaftar, mengisi alamat, atau melakukan pemesanan.',
                    'Otomatis, melalui sesi dan cookie ketika Anda menggunakan situs.',
                    'Penyedia layanan kami, misalnya Midtrans (status pembayaran) dan Biteship beserta kurir (status pengiriman).',
                ],
            ],
            [
                'title' => 'Cara kami menggunakan informasi Anda',
                'items' => [
                    'Memproses pesanan, pembayaran, dan pengiriman, termasuk membuat resi dan menampilkan status pelacakan.',
                    'Mengelola akun, keranjang, dan wishlist Anda.',
                    'Menghubungi Anda terkait pesanan, misalnya konfirmasi pembayaran atau perubahan status pengiriman.',
                    'Menjaga keamanan situs, mencegah penyalahgunaan, penipuan, dan pembelian berulang yang tidak wajar.',
                    'Memenuhi kewajiban hukum, perpajakan, dan pembukuan.',
                    'Meningkatkan layanan dan pengalaman belanja Anda.',
                ],
                'text_after' => 'Apabila di kemudian hari kami mengirim informasi promosi, kami akan menyediakan cara bagi Anda untuk berhenti menerimanya.',
            ],
            [
                'title' => 'Cara kami membagikan informasi Anda',
                'text'  => ['Kami tidak menjual informasi pribadi Anda. Kami hanya membagikannya seperlunya kepada:'],
                'items' => [
                    'Midtrans, untuk memproses pembayaran.',
                    'Biteship dan perusahaan kurir (misalnya JNE dan J&T), berupa nama, nomor telepon, alamat tujuan, dan rincian paket agar pesanan dapat dijemput dan diantar.',
                    'Penyedia hosting dan infrastruktur yang membantu menjalankan situs kami.',
                    'Pihak berwenang, apabila diwajibkan oleh hukum atau proses hukum yang sah.',
                    'Pihak lain dalam hal terjadi penggabungan, akuisisi, atau penjualan bisnis, dengan perlindungan yang setara.',
                ],
            ],
            [
                'title' => 'Cookie',
                'text'  => [
                    'Kami menggunakan cookie sesi yang diperlukan agar Anda tetap masuk, keranjang tidak hilang, dan formulir checkout dapat dipulihkan jika halaman dimuat ulang. Cookie ini tidak dapat dimatikan tanpa mengganggu fungsi dasar situs.',
                    'Anda dapat menghapus atau memblokir cookie melalui pengaturan peramban, namun sebagian fitur mungkin tidak berjalan semestinya.',
                ],
            ],
            [
                'title' => 'Situs dan tautan pihak ketiga',
                'text'  => [
                    'Situs kami memuat tautan ke pihak lain, seperti Shopee, Tokopedia, TikTok Shop, dan media sosial. Kami tidak bertanggung jawab atas kebijakan privasi maupun isi situs tersebut. Kami menyarankan Anda membaca kebijakan privasi masing-masing sebelum membagikan informasi di sana.',
                ],
            ],
            [
                'title' => 'Data anak-anak',
                'text'  => [
                    'Layanan kami tidak ditujukan bagi anak-anak, dan kami tidak dengan sengaja mengumpulkan data pribadi anak. Jika Anda orang tua atau wali dan mengetahui anak Anda memberikan data kepada kami, hubungi kami agar data tersebut dapat dihapus.',
                ],
            ],
            [
                'title' => 'Keamanan dan penyimpanan data',
                'text'  => [
                    'Kami menerapkan langkah teknis yang wajar untuk melindungi data Anda, antara lain koneksi terenkripsi, penyimpanan kata sandi dalam bentuk hash, dan pembatasan akses. Meski begitu, tidak ada sistem yang sepenuhnya bebas risiko, sehingga kami tidak dapat memberikan jaminan mutlak.',
                    'Kami menyimpan data selama akun Anda aktif atau selama diperlukan untuk menyelesaikan transaksi, menangani keluhan, serta memenuhi kewajiban hukum dan pembukuan.',
                ],
            ],
            [
                'title' => 'Hak dan pilihan Anda',
                'text'  => ['Sesuai Undang-Undang Nomor 27 Tahun 2022 tentang Pelindungan Data Pribadi, Anda berhak untuk:'],
                'items' => [
                    'Mengakses dan memperoleh salinan data pribadi Anda.',
                    'Memperbaiki data yang tidak akurat atau tidak lengkap.',
                    'Meminta penghapusan atau pemusnahan data Anda, sepanjang tidak bertentangan dengan kewajiban hukum kami.',
                    'Menarik persetujuan pemrosesan data dan mengajukan keberatan atas pemrosesan tertentu.',
                ],
                'text_after' => 'Untuk menggunakan hak tersebut, hubungi kami melalui email di bawah. Kami dapat meminta verifikasi identitas terlebih dahulu demi keamanan akun Anda.',
            ],
            
            [
                'title' => 'Perubahan kebijakan ini',
                'text'  => [
                    'Kami dapat memperbarui kebijakan ini dari waktu ke waktu. Versi terbaru selalu ditampilkan di halaman ini beserta tanggal pembaruannya. Penggunaan layanan setelah pembaruan berarti Anda menerima perubahan tersebut.',
                ],
            ],
        ];
    }
}