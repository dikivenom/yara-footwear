<?php

namespace App\Services;

use Aliziodev\Biteship\Contracts\BiteshipClientInterface;
use Aliziodev\Biteship\Exceptions\ApiException;
use Aliziodev\Biteship\Exceptions\RateLimitException;
use Aliziodev\Biteship\Exceptions\ValidationException;
use App\Exceptions\ShippingLabelPlanException;
use App\Models\Order;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use RuntimeException;

/**
 * Mengambil label pengiriman RESMI (PDF) dari Biteship Shipping Label API:
 * GET /v1/orders/{order_id}/shipping_labels
 *
 * Butuh paket Biteship Grow atau lebih tinggi. Label adalah snapshot saat pertama
 * dibuat, jadi hanya diminta setelah resi terbit.
 */
class BiteshipShippingLabelService
{
    public function __construct(private readonly BiteshipClientInterface $client) {}

    /** Pilihan ukuran kertas => nama di popup. */
    public const PAPER_SIZES = [
        '10x15cm' => 'Thermal (10 x 15 cm)',
        '8x10cm'  => '8 x 10 cm',
        'a4'      => 'A4',
    ];

    /** Parameter API => nama di popup (sama dengan popup "Print Label" di dashboard Biteship). */
    public const OPTIONS = [
        'insurance_shown'        => 'Nilai Asuransi',
        'insurance_fee_shown'    => 'Nominal Asuransi',
        'shipping_fee_shown'     => 'Ongkos Kirim',
        'items_shown'            => 'Daftar Barang',
        'item_description_shown' => 'Deskripsi Barang',
        'item_sku_shown'         => 'SKU Barang',
        'origin_phone_shown'     => 'No. Telp Pengirim',
        'origin_address_shown'   => 'Alamat Pengirim',
        'receiver_phone_shown'   => 'No. Telp Penerima',
        'censor_receiver_name'   => 'Sensor Nama Penerima',
    ];

    private const MAX_ATTEMPTS = 4;

    /**
     * @param  array<int, string>  $enabled  kunci OPTIONS yang dicentang
     * @return string isi file PDF
     *
     * @throws ShippingLabelPlanException kalau paket Biteship belum mendukung
     * @throws RuntimeException untuk kegagalan lain (pesan aman ditampilkan ke admin)
     */
    public function pdf(Order $order, array $enabled, string $paperSize): string
    {
        $biteshipOrderId = $order->biteshipOrder?->biteship_order_id
            ?? throw new RuntimeException('Pesanan ini belum punya order Biteship.');

        if (! filled($order->tracking_number)) {
            throw new RuntimeException('Resi belum diterbitkan oleh Biteship.');
        }

        if (! array_key_exists($paperSize, self::PAPER_SIZES)) {
            throw new RuntimeException('Ukuran label tidak valid.');
        }

        $query = ['paper_size' => $paperSize];

        foreach (array_keys(self::OPTIONS) as $option) {
            $query[$option] = in_array($option, $enabled, true) ? 'true' : 'false';
        }

        $fileUrl = $this->fetchFileUrl($biteshipOrderId, $query);

        $fileUrlParts = parse_url($fileUrl);
        if (($fileUrlParts['scheme'] ?? null) !== 'https' || empty($fileUrlParts['host'])) {
            throw new RuntimeException('URL file label dari Biteship tidak valid.');
        }

        // File PDF disimpan di server Biteship; kunci API TIDAK ikut dikirim ke sana.
        $file = Http::timeout(30)->get($fileUrl);

        if (! $file->successful() || ! str_starts_with($file->body(), '%PDF')) {
            throw new RuntimeException('File label dari Biteship tidak dapat diunduh.');
        }

        return $file->body();
    }

    private function fetchFileUrl(string $biteshipOrderId, array $query): string
    {
        for ($attempt = 1; $attempt <= self::MAX_ATTEMPTS; $attempt++) {
            try {
                $response = $this->client->get("/v1/orders/{$biteshipOrderId}/shipping_labels", $query);
            } catch (ValidationException) {
                // Biteship mendokumentasikan 42200002 sebagai paket yang belum mendukung API label.
                throw new ShippingLabelPlanException();
            } catch (RateLimitException) {
                throw new RuntimeException('Terlalu banyak permintaan ke Biteship. Coba lagi sebentar.');
            } catch (ApiException $exception) {
                if ($exception->statusCode() === 503 && $attempt < self::MAX_ATTEMPTS) {
                    Sleep::for(1)->second();

                    continue;
                }

                throw new RuntimeException(match ($exception->statusCode()) {
                    400 => 'Order tidak ditemukan di Biteship.',
                    429 => 'Terlalu banyak permintaan ke Biteship. Coba lagi sebentar.',
                    503 => 'Label masih diproses Biteship. Coba lagi sebentar.',
                    default => 'Biteship gagal membuat label pengiriman.',
                });
            }

            if (($response['success'] ?? false) === true) {
                return data_get($response, 'shipping_label.file_url')
                    ?? throw new RuntimeException('Biteship tidak mengembalikan URL label.');
            }

            throw new RuntimeException('Biteship tidak berhasil mengembalikan label pengiriman.');
        }

        throw new RuntimeException('Label masih diproses Biteship. Coba lagi sebentar.');
    }
}   