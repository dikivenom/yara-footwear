<?php

namespace App\Livewire;

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Syarat & Ketentuan – Yara Footwear')]
class TermsOfService extends Component
{
    // Ubah angka ini kalau kebijakan penukaran Yara berbeda.
    protected int $returnDays = 7;
    protected int $reservationMinutes = 30;

    public function render()
    {
        return view('livewire.terms-of-service', [
            'title'     => 'Syarat & Ketentuan',
            'updatedAt' => '13 Desember 2026',
            'email'     => 'hello@yarafootwear.com',
            'intro'     => 'Dengan mengakses atau berbelanja di situs Yara Footwear, kamu menyetujui syarat dan ketentuan di halaman ini. Mohon dibaca sebelum melakukan pemesanan. Jika tidak setuju, silakan berhenti menggunakan layanan kami.',
            'sections'  => $this->sections(),
        ]);
    }

    protected function sections(): array
    {
        return [
            [
                'title' => 'Pendahuluan',
                'text'  => [
                    'Yara Footwear ("kami") adalah toko daring yang menjual alas kaki. Syarat ini berlaku untuk seluruh penggunaan situs, akun, dan transaksi di Yara Footwear. Penggunaan data pribadimu diatur terpisah dalam Kebijakan Privasi.',
                ],
            ],
            [
                'title' => 'Akun pengguna',
                'items' => [
                    'Untuk checkout, kamu perlu memiliki akun dan masuk (login). Keranjang dapat diisi sebelum masuk.',
                    'Data yang kamu berikan, seperti nama, nomor telepon, dan alamat, harus benar dan terbaru.',
                    'Kamu bertanggung jawab menjaga kerahasiaan kata sandi dan seluruh aktivitas di akunmu.',
                    'Kami dapat menangguhkan atau menutup akun yang terindikasi menyalahgunakan layanan, melakukan penipuan, atau melanggar syarat ini.',
                ],
            ],
            [
                'title' => 'Produk dan harga',
                'items' => [
                    'Semua harga ditampilkan dalam Rupiah (IDR). Harga, diskon, ketersediaan stok, dan deskripsi produk dapat berubah sewaktu-waktu tanpa pemberitahuan.',
                    'Warna produk pada foto dapat tampak sedikit berbeda tergantung pengaturan layar perangkatmu. Periksa pilihan ukuran dan warna sebelum membayar.',
                    'Jika terjadi kesalahan yang jelas pada harga atau stok, kami berhak membatalkan pesanan dan mengembalikan pembayaran yang sudah diterima secara penuh.',
                ],
            ],
            [
                'title' => 'Pemesanan dan pembayaran',
                'items' => [
                    'Pembayaran diproses melalui Midtrans dengan metode yang tersedia saat checkout. Kami tidak menyimpan nomor kartu atau detail rekeningmu.',
                    "Setelah pesanan dibuat, stok dipesankan untukmu selama {$this->reservationMinutes} menit. Jika pembayaran belum selesai dalam waktu tersebut, pesanan kedaluwarsa otomatis dan stok dilepas kembali.",
                    'Pesanan dianggap sah setelah pembayaran terverifikasi. Status pembayaran dapat dilihat di halaman Detail Pesanan.',
                    'Kamu dapat membatalkan pesanan yang belum dibayar melalui halaman Detail Pesanan. Jumlah pesanan yang belum dibayar dalam satu waktu dibatasi untuk mencegah penyalahgunaan stok.',
                ],
            ],
            [
                'title' => 'Kode promo dan voucher',
                'items' => [
                    'Setiap kode promo berlaku sesuai syarat yang tertera, misalnya minimum belanja, masa berlaku, dan batas potongan.',
                    'Satu pesanan hanya dapat memakai satu kode promo. Potongan ongkir dapat memiliki batas maksimal, dan selisih ongkir di atas batas tersebut tetap menjadi tanggungan pembeli.',
                    'Kode promo tidak dapat diuangkan. Kami berhak membatalkan promo atau pesanan yang terindikasi memakai promo secara curang.',
                ],
            ],
            [
                'title' => 'Pengiriman',
                'items' => [
                    'Kami hanya melayani pengiriman ke alamat di wilayah Indonesia. Kami tidak melayani pengiriman ke luar negeri.',
                    'Ongkos kirim dihitung otomatis saat checkout berdasarkan alamat tujuan, berat paket, dan kurir yang kamu pilih. Kurir dan layanan yang tersedia dapat berbeda untuk setiap alamat.',
                    'Pengiriman dilakukan melalui mitra kurir dengan dukungan Biteship. Nomor resi dibuat setelah pembayaran terverifikasi dan dapat dilacak di halaman Lacak Pesanan.',
                    'Estimasi waktu pengiriman hanya perkiraan dan bukan jaminan. Keterlambatan akibat kurir, cuaca, hari libur, atau keadaan di luar kendali kami bukan tanggung jawab kami.',
                    'Kamu wajib memastikan alamat, kecamatan, kode pos, dan nomor telepon sudah benar. Kerugian akibat data pengiriman yang keliru menjadi tanggung jawab pembeli.',
                    'Periksa kondisi paket saat diterima. Jika kemasan rusak, sebaiknya dokumentasikan saat paket dibuka dan segera hubungi kami.',
                ],
            ],
            [
                'title' => 'Penukaran dan pengembalian dana',
                'items' => [
                    "Pengajuan penukaran atau pengembalian dapat dilakukan paling lambat {$this->returnDays} hari setelah paket diterima, jika produk cacat produksi, rusak saat pengiriman, atau tidak sesuai pesanan.",
                    'Hubungi kami melalui email dengan menyertakan nomor pesanan, foto produk, dan video saat paket dibuka sebagai bukti.',
                    'Produk harus belum dipakai, tidak dicuci, dan dikembalikan dengan kemasan serta kelengkapan aslinya. Kami tidak menerima pengembalian karena salah memilih ukuran atau berubah pikiran, kecuali kami nyatakan lain.',
                    'Jika pengajuan disetujui, kami akan menukar produk (sesuai ketersediaan stok) atau mengembalikan dana melalui metode yang kami tentukan bersama kamu.',
                    'Pesanan yang kedaluwarsa atau dibatalkan sebelum dibayar tidak memerlukan pengembalian dana. Jika pembayaran sempat masuk, dana dikembalikan sesuai ketentuan penyedia pembayaran.',
                ],
            ],
            [
                'title' => 'Hak kekayaan intelektual',
                'text'  => [
                    'Seluruh konten di situs ini, termasuk foto, logo, nama merek, desain, dan teks, adalah milik Yara Footwear atau pemberi lisensinya. Kamu tidak boleh menyalin, mendistribusikan ulang, atau memodifikasinya tanpa izin tertulis dari kami.',
                ],
            ],
            [
                'title' => 'Pembatasan tanggung jawab',
                'text'  => [
                    'Sejauh diizinkan oleh hukum, kami tidak bertanggung jawab atas kerugian tidak langsung yang timbul dari penggunaan situs atau ketidakmampuan mengaksesnya, termasuk gangguan layanan pihak ketiga seperti penyedia pembayaran dan kurir. Tanggung jawab kami atas suatu pesanan terbatas pada nilai pesanan tersebut. Ketentuan ini tidak mengurangi hak konsumen yang dijamin undang-undang.',
                ],
            ],
            [
                'title' => 'Hukum yang berlaku',
                'text'  => [
                    'Syarat ini tunduk pada hukum Republik Indonesia. Kami mengutamakan penyelesaian sengketa secara musyawarah. Jika tidak tercapai, sengketa diselesaikan melalui pengadilan negeri yang berwenang di Indonesia.',
                ],
            ],
            [
                'title' => 'Perubahan syarat',
                'text'  => [
                    'Kami dapat memperbarui syarat ini sewaktu-waktu. Versi terbaru selalu tersedia di halaman ini beserta tanggal pembaruannya. Dengan tetap menggunakan layanan setelah pembaruan, kamu dianggap menyetujui perubahan tersebut.',
                ],
            ],
        ];
    }
}