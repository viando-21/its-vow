<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ResetDemoDataCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'demo:reset {--force : Jalankan tanpa konfirmasi interaktif}';

    /**
     * The console command description.
     */
    protected $description = 'Kosongkan seluruh data transaksi/demo untuk memulai demo dari awal (tetap mempertahankan admin, kategori, toko utama, dan pengaturan)';

    /**
     * Tables cleared during a fresh demo reset while keeping core master data intact.
     *
     * @var list<string>
     */
    protected array $demoTables = [
        'cart_items',
        'carts',
        'customer_addresses',
        'inventory_balances',
        'order_items',
        'order_status_histories',
        'orders',
        'password_reset_tokens',
        'payment_notifications',
        'payments',
        'product_images',
        'product_variants',
        'products',
        'sessions',
        'cache',
        'cache_locks',
        'jobs',
        'job_batches',
        'failed_jobs',
        'shipments',
        'stock_adjustment_items',
        'stock_adjustments',
        'stock_movements',
        'stock_opname_items',
        'stock_opname_sessions',
        'warehouse_locations',
    ];

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if (app()->environment('production')) {
            $this->error('Perintah demo:reset dilarang dijalankan di environment production.');
            return self::FAILURE;
        }

        if (
            !$this->option('force')
            && !$this->confirm('Kosongkan seluruh data produk, rak, stok, stock opname, customer, keranjang, dan pesanan?')
        ) {
            $this->info('Proses demo:reset dibatalkan.');
            return self::SUCCESS;
        }

        $truncatedCount = 0;

        Schema::disableForeignKeyConstraints();
        try {
            foreach ($this->demoTables as $table) {
                if (Schema::hasTable($table)) {
                    DB::table($table)->truncate();
                    $truncatedCount++;
                }
            }

            $deletedCustomers = DB::table('users')->where('role', '!=', 'admin')->delete();
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        $deletedFiles = $this->cleanUploadedProductImages();

        $admins = DB::table('users')
            ->where('role', 'admin')
            ->select('id', 'name', 'email', 'role', 'is_active')
            ->get();

        if ($admins->isEmpty()) {
            $this->warn('Tidak ada akun admin tersisa di tabel users. Buat akun admin baru dengan: php artisan make:admin');
        } else {
            $this->info('Akun Admin yang dipertahankan:');
            $this->table(
                ['ID', 'Nama', 'Email', 'Role', 'Status'],
                $admins->map(fn ($u) => [
                    $u->id,
                    $u->name,
                    $u->email,
                    $u->role,
                    $u->is_active ? 'Aktif' : 'Nonaktif',
                ])->all()
            );
        }

        $categories = DB::table('categories')->orderBy('id')->pluck('name')->all();
        $warehouses = DB::table('warehouses')->select('id', 'code', 'name', 'is_active')->get();
        $settingsCount = DB::table('application_settings')->count();

        $this->info("Tabel demo dikosongkan: {$truncatedCount}");
        $this->info("Akun non-admin dihapus: {$deletedCustomers}");
        $this->info("File upload produk dihapus: {$deletedFiles}");
        $this->line('Kategori dipertahankan (' . count($categories) . '): ' . implode(', ', $categories));
        $this->line('Toko aktif dipertahankan: ' . $warehouses->map(fn ($w) => "{$w->code} ({$w->name})")->implode(', '));
        $this->line("Application settings dipertahankan: {$settingsCount} baris");

        return self::SUCCESS;
    }

    /**
     * Remove uploaded product images from storage/app/public/products without touching static assets.
     */
    protected function cleanUploadedProductImages(): int
    {
        $deleted = 0;
        $uploadDir = storage_path('app/public/products');

        if (!is_dir($uploadDir)) {
            return 0;
        }

        $iterator = new \DirectoryIterator($uploadDir);
        foreach ($iterator as $fileInfo) {
            if ($fileInfo->isDot() || $fileInfo->getFilename() === '.gitignore') {
                continue;
            }
            if ($fileInfo->isFile() && @unlink($fileInfo->getPathname())) {
                $deleted++;
            }
        }

        return $deleted;
    }
}
