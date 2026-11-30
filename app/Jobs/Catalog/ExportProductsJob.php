<?php

namespace App\Jobs\Catalog;

use App\Enums\TransferStatus;
use App\Models\DataTransfer;
use App\Models\Product;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ExportProductsJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(public DataTransfer $transfer) {}

    public function handle(): void
    {
        $transfer = $this->transfer->fresh();
        if ($transfer === null) {
            return;
        }

        $transfer->update(['status' => TransferStatus::Processing]);

        try {
            $filters = $transfer->filters ?? [];

            $query = Product::query()
                ->with(['brand:id,name', 'categories:id,name'])
                ->when($transfer->vendor_id !== null, fn ($q) => $q->where('vendor_id', $transfer->vendor_id))
                ->when(! empty($filters['status']), fn ($q) => $q->where('status', $filters['status']))
                ->when(! empty($filters['type']), fn ($q) => $q->where('type', $filters['type']))
                ->when(! empty($filters['brand_id']), fn ($q) => $q->where('brand_id', (int) $filters['brand_id']))
                ->when(! empty($filters['search']), fn ($q) => $q->where('name', 'like', '%'.$filters['search'].'%'));

            $handle = fopen('php://temp', 'r+');
            fputcsv($handle, [
                'code',
                'sku',
                'name',
                'type',
                'regular_price',
                'sale_price',
                'stock_qty',
                'status',
                'category',
                'brand',
                'barcode',
                'short_description',
            ]);

            $total = 0;

            $query->orderBy('id')->chunk(200, function ($products) use ($handle, &$total): void {
                foreach ($products as $product) {
                    $total++;
                    fputcsv($handle, [
                        $product->code,
                        $product->sku,
                        $product->name,
                        $product->type?->value ?? 'simple',
                        $product->regular_price,
                        $product->sale_price,
                        $product->stock_qty,
                        $product->status?->value ?? 'draft',
                        $product->categories->first()?->name,
                        $product->brand?->name,
                        $product->barcode,
                        $product->short_description,
                    ]);
                }
            });

            rewind($handle);
            $contents = (string) stream_get_contents($handle);
            fclose($handle);

            Storage::disk($transfer->disk)->put($transfer->file_path, $contents);

            $transfer->update([
                'status' => TransferStatus::Completed,
                'total_rows' => $total,
                'processed_rows' => $total,
                'finished_at' => now(),
            ]);
        } catch (Throwable $e) {
            $transfer->update([
                'status' => TransferStatus::Failed,
                'failed_rows' => 1,
                'errors' => [['row' => 0, 'message' => $e->getMessage()]],
                'finished_at' => now(),
            ]);
        }
    }
}
