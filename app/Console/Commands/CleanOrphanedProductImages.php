<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class CleanOrphanedProductImages extends Command
{
    protected $signature = 'products:cleanup-orphaned-images';

    protected $description = 'Hapus file gambar produk yang tidak memiliki referensi di database';

    public function handle()
    {
        $this->info('🔍 Memulai pemindaian file orphaned...');

        $disk = Storage::disk('public');
        $baseDir = 'products';

        // Ambil semua file di folder products (recursive)
        $allFiles = $disk->allFiles($baseDir);

        // Kumpulkan file yang masih direferensi di database
        $referencedFiles = [];

        // Dari Product thumbnails
        Product::whereNotNull('thumbnail')
            ->pluck('thumbnail')
            ->each(function ($file) use (&$referencedFiles) {
                $referencedFiles[] = $file;
            });

        // Dari ProductImage images
        ProductImage::whereNotNull('image')
            ->pluck('image')
            ->each(function ($file) use (&$referencedFiles) {
                $referencedFiles[] = $file;
            });

        // Cari file orphaned
        $orphanedFiles = array_filter($allFiles, fn($file) => !in_array($file, $referencedFiles));

        if (empty($orphanedFiles)) {
            $this->info('✅ Tidak ada file orphaned yang ditemukan.');
            return 0;
        }

        // Tampilkan file orphaned yang akan dihapus
        $this->warn('⚠️  File orphaned yang ditemukan:');
        $this->table(['File'], array_map(fn($f) => [$f], $orphanedFiles));

        $count = count($orphanedFiles);
        $this->line('');
        $this->warn("Total: {$count} file akan dihapus");
        $this->line('');

        // Confirm sebelum delete
        if (!$this->confirm('Lanjutkan penghapusan?')) {
            $this->info('❌ Pembersihan dibatalkan.');
            return 0;
        }

        // Hapus file
        $deletedCount = 0;
        $failedCount = 0;

        foreach ($orphanedFiles as $file) {
            try {
                if ($disk->delete($file)) {
                    $this->line("✓ Dihapus: {$file}");
                    $deletedCount++;
                } else {
                    $this->error("✗ Gagal menghapus: {$file}");
                    $failedCount++;
                }
            } catch (\Exception $e) {
                $this->error("✗ Error menghapus {$file}: {$e->getMessage()}");
                $failedCount++;
            }
        }

        $this->line('');
        $this->info("✅ Selesai!");
        $this->info("   Dihapus: {$deletedCount} file");
        if ($failedCount > 0) {
            $this->warn("   Gagal: {$failedCount} file");
        }

        return 0;
    }
}
