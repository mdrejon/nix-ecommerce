<?php

namespace App\Jobs\Catalog;

use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\TransferStatus;
use App\Models\Brand;
use App\Models\Category;
use App\Models\DataTransfer;
use App\Models\Product;
use App\Services\Catalog\ProductService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class ImportProductsJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(public DataTransfer $transfer) {}

    public function handle(ProductService $productService): void
    {
        $transfer = $this->transfer->fresh();
        if ($transfer === null) {
            return;
        }

        $transfer->update(['status' => TransferStatus::Processing]);

        $total = 0;
        $processed = 0;
        $failed = 0;
        $errors = [];

        try {
            $stream = Storage::disk($transfer->disk)->readStream($transfer->file_path);
            if ($stream === false) {
                throw new \RuntimeException('Import CSV file could not be opened.');
            }

            $headers = null;
            $rowNumber = 0;

            while (($row = fgetcsv($stream)) !== false) {
                if ($headers === null) {
                    $headers = array_map(fn ($col) => strtolower(trim((string) $col)), $row);

                    continue;
                }

                if ($row === [null] || $row === []) {
                    continue;
                }

                $rowNumber++;
                $total++;
                $assoc = [];
                foreach ($headers as $index => $header) {
                    $assoc[$header] = isset($row[$index]) ? trim((string) $row[$index]) : null;
                }

                try {
                    $this->processRow($assoc, $transfer->vendor_id, $productService);
                    $processed++;
                } catch (Throwable $e) {
                    $failed++;
                    $errors[] = ['row' => $rowNumber, 'message' => $e->getMessage()];
                }
            }

            fclose($stream);

            $transfer->update([
                'status' => TransferStatus::Completed,
                'total_rows' => $total,
                'processed_rows' => $processed,
                'failed_rows' => $failed,
                'errors' => $errors !== [] ? $errors : null,
                'finished_at' => now(),
            ]);
        } catch (Throwable $e) {
            $transfer->update([
                'status' => TransferStatus::Failed,
                'total_rows' => $total,
                'processed_rows' => $processed,
                'failed_rows' => $failed + 1,
                'errors' => array_merge($errors, [['row' => 0, 'message' => $e->getMessage()]]),
                'finished_at' => now(),
            ]);
        }
    }

    /**
     * @param  array<string, ?string>  $row
     */
    protected function processRow(array $row, ?int $vendorId, ProductService $productService): void
    {
        $name = (string) ($row['name'] ?? '');
        if ($name === '') {
            throw new \InvalidArgumentException('Product name is required.');
        }

        if (! isset($row['regular_price']) || ! is_numeric($row['regular_price']) || (float) $row['regular_price'] < 0) {
            throw new \InvalidArgumentException('Valid non-negative regular_price is required.');
        }

        $type = ! empty($row['type']) ? $row['type'] : ProductType::Simple->value;
        if (ProductType::tryFrom($type) === null) {
            throw new \InvalidArgumentException("Invalid product type [{$type}].");
        }

        $status = ! empty($row['status']) ? $row['status'] : ProductStatus::Draft->value;
        if (ProductStatus::tryFrom($status) === null) {
            throw new \InvalidArgumentException("Invalid product status [{$status}].");
        }

        if ($vendorId !== null && setting('product.require_approval', true) && $status === ProductStatus::Published->value) {
            $status = ProductStatus::PendingReview->value;
        }

        $categoryIds = [];
        if (! empty($row['category'])) {
            $cat = Category::query()
                ->where('name', $row['category'])
                ->orWhere('slug', Str::slug($row['category']))
                ->first();

            if ($cat === null) {
                $cat = Category::query()->create(['name' => $row['category'], 'is_active' => true]);
            }
            $categoryIds[] = $cat->id;
        }

        $brandId = null;
        if (! empty($row['brand'])) {
            $brand = Brand::query()
                ->where('name', $row['brand'])
                ->orWhere('slug', Str::slug($row['brand']))
                ->first();

            $brandId = $brand?->id;
        }

        $sku = ! empty($row['sku']) ? $row['sku'] : null;

        $payload = [
            'name' => $name,
            'sku' => $sku,
            'type' => $type,
            'regular_price' => (float) $row['regular_price'],
            'sale_price' => isset($row['sale_price']) && $row['sale_price'] !== '' ? (float) $row['sale_price'] : null,
            'stock_qty' => isset($row['stock_qty']) && is_numeric($row['stock_qty']) ? (int) $row['stock_qty'] : 0,
            'manage_stock' => true,
            'status' => $status,
            'brand_id' => $brandId,
            'barcode' => ! empty($row['barcode']) ? $row['barcode'] : null,
            'short_description' => ! empty($row['short_description']) ? $row['short_description'] : null,
            'category_ids' => $categoryIds,
        ];

        $existing = $sku !== null
            ? Product::query()
                ->where('sku', $sku)
                ->when($vendorId !== null, fn ($q) => $q->where('vendor_id', $vendorId), fn ($q) => $q->whereNull('vendor_id'))
                ->first()
            : null;

        if ($existing !== null) {
            $productService->update($existing, $payload);
        } else {
            $productService->create($payload, $vendorId);
        }
    }
}
