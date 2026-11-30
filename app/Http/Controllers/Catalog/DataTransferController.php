<?php

namespace App\Http\Controllers\Catalog;

use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\TransferDirection;
use App\Enums\TransferStatus;
use App\Http\Controllers\Controller;
use App\Jobs\Catalog\ExportProductsJob;
use App\Jobs\Catalog\ImportProductsJob;
use App\Models\DataTransfer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DataTransferController extends Controller
{
    public function imports(Request $request): Response
    {
        $vendor = $this->resolvePanelVendor($request);
        $this->authorizeRead($request, $vendor !== null);

        $transfers = DataTransfer::query()
            ->when($vendor !== null, fn ($q) => $q->where('entity', 'products')->where('vendor_id', $vendor->id))
            ->where('direction', TransferDirection::Import)
            ->latest()
            ->paginate(25);

        return Inertia::render($vendor !== null ? 'Vendor/Products/Import' : 'Admin/DataTransfers/Imports', [
            'items' => $transfers,
        ]);
    }

    public function exports(Request $request): Response
    {
        $vendor = $this->resolvePanelVendor($request);
        $this->authorizeRead($request, $vendor !== null);

        $transfers = DataTransfer::query()
            ->when($vendor !== null, fn ($q) => $q->where('entity', 'products')->where('vendor_id', $vendor->id))
            ->where('direction', TransferDirection::Export)
            ->latest()
            ->paginate(25);

        return Inertia::render($vendor !== null ? 'Vendor/Products/Export' : 'Admin/DataTransfers/Exports', [
            'items' => $transfers,
        ]);
    }

    public function showImport(Request $request): Response
    {
        $vendor = $this->resolvePanelVendor($request);
        $this->authorizeWrite($request, $vendor !== null);

        return Inertia::render($vendor !== null ? 'Vendor/Products/Import' : 'Admin/DataTransfers/ImportProducts');
    }

    public function storeImport(Request $request): RedirectResponse
    {
        $vendor = $this->resolvePanelVendor($request);
        $this->authorizeWrite($request, $vendor !== null);

        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:10240'],
        ]);

        $path = $request->file('file')->store('imports/products', 'local');

        $transfer = DataTransfer::query()->create([
            'user_id' => $request->user()->id,
            'vendor_id' => $vendor?->id,
            'direction' => TransferDirection::Import,
            'entity' => 'products',
            'file_path' => $path,
            'disk' => 'local',
            'status' => TransferStatus::Queued,
        ]);

        ImportProductsJob::dispatch($transfer);

        return back()->with('success', 'Product import queued.');
    }

    public function downloadSample(Request $request): StreamedResponse
    {
        $vendor = $this->resolvePanelVendor($request);
        $this->authorizeRead($request, $vendor !== null);

        return response()->streamDownload(function (): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['sku', 'name', 'type', 'regular_price', 'sale_price', 'stock_qty', 'status', 'category', 'brand', 'barcode', 'short_description']);
            fputcsv($out, ['SAMPLE-001', 'Sample Cotton Tee', 'simple', '950', '800', '25', 'published', 'Fashion', '', '1234567890123', 'Comfortable cotton tee']);
            fclose($out);
        }, 'products-sample.csv', ['Content-Type' => 'text/csv']);
    }

    public function showExport(Request $request): Response
    {
        $vendor = $this->resolvePanelVendor($request);
        $this->authorizeRead($request, $vendor !== null);

        return Inertia::render($vendor !== null ? 'Vendor/Products/Export' : 'Admin/DataTransfers/ExportProducts', [
            'statuses' => ProductStatus::options(),
            'types' => ProductType::options(),
        ]);
    }

    public function storeExport(Request $request): RedirectResponse
    {
        $vendor = $this->resolvePanelVendor($request);
        $this->authorizeRead($request, $vendor !== null);

        $filters = $request->only(['status', 'type', 'brand_id', 'search']);
        $filename = 'exports/products/products-'.now()->format('YmdHis').'-'.uniqid().'.csv';

        $transfer = DataTransfer::query()->create([
            'user_id' => $request->user()->id,
            'vendor_id' => $vendor?->id,
            'direction' => TransferDirection::Export,
            'entity' => 'products',
            'file_path' => $filename,
            'disk' => 'local',
            'filters' => $filters,
            'status' => TransferStatus::Queued,
        ]);

        ExportProductsJob::dispatch($transfer);

        return back()->with('success', 'Product export queued.');
    }

    public function downloadExport(Request $request, DataTransfer $transfer): StreamedResponse
    {
        abort_unless((int) $transfer->user_id === (int) $request->user()?->id, 403);
        abort_unless($transfer->direction === TransferDirection::Export, 404);
        abort_unless(Storage::disk($transfer->disk)->exists($transfer->file_path), 404);

        return Storage::disk($transfer->disk)->download($transfer->file_path);
    }

    public function destroy(Request $request, DataTransfer $transfer): RedirectResponse
    {
        $vendor = $this->resolvePanelVendor($request);
        $this->authorizeWrite($request, $vendor !== null);

        if ($vendor !== null && (int) $transfer->vendor_id !== (int) $vendor->id) {
            abort(403);
        }

        if ($transfer->file_path && Storage::disk($transfer->disk)->exists($transfer->file_path)) {
            Storage::disk($transfer->disk)->delete($transfer->file_path);
        }

        $transfer->delete();

        return back()->with('success', __('Transfer record deleted.'));
    }

    protected function resolvePanelVendor(Request $request): ?object
    {
        if (! $request->is('vendor', 'vendor/*')) {
            return null;
        }

        $vendor = $request->user()?->currentVendor();
        abort_if($vendor === null, 403);

        return $vendor;
    }

    protected function authorizeRead(Request $request, bool $isVendor): void
    {
        $permission = $isVendor ? 'vendor.products.view' : 'products.view';
        abort_unless($request->user()?->can($permission), 403);
    }

    protected function authorizeWrite(Request $request, bool $isVendor): void
    {
        $permission = $isVendor ? 'vendor.products.create' : 'products.create';
        abort_unless($request->user()?->can($permission), 403);
    }
}
