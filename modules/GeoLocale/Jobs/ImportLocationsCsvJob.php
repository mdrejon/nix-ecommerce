<?php

namespace Modules\GeoLocale\Jobs;

use App\Enums\TransferStatus;
use App\Models\DataTransfer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Modules\GeoLocale\Models\City;
use Modules\GeoLocale\Models\Country;
use Modules\GeoLocale\Models\State;
use Modules\GeoLocale\Services\LocationCache;
use Throwable;

class ImportLocationsCsvJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(public DataTransfer $transfer) {}

    public function handle(LocationCache $locationCache): void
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
                    $this->importRow($transfer->entity, $assoc);
                    $processed++;
                } catch (Throwable $e) {
                    $failed++;
                    $errors[] = ['row' => $rowNumber, 'message' => $e->getMessage()];
                }
            }

            fclose($stream);

            $locationCache->bumpVersion();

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
    protected function importRow(string $entity, array $row): void
    {
        if ($entity === 'countries') {
            $iso2 = strtoupper((string) ($row['iso2'] ?? ''));
            if ($iso2 === '' || empty($row['name'])) {
                throw new \InvalidArgumentException('Country row requires name and iso2.');
            }

            Country::query()->updateOrCreate(
                ['iso2' => $iso2],
                [
                    'name' => $row['name'],
                    'iso3' => strtoupper((string) ($row['iso3'] ?? $iso2.'X')),
                    'phone_code' => (string) ($row['phone_code'] ?? ''),
                    'currency_code' => ! empty($row['currency_code']) ? strtoupper($row['currency_code']) : null,
                    'is_active' => true,
                ],
            );

            return;
        }

        if ($entity === 'states') {
            $country = Country::query()->where('iso2', strtoupper((string) ($row['country_iso2'] ?? '')))->firstOrFail();
            if (empty($row['name'])) {
                throw new \InvalidArgumentException('State row requires name.');
            }

            State::query()->updateOrCreate(
                ['country_id' => $country->id, 'name' => $row['name']],
                ['code' => $row['code'] ?: null, 'is_active' => true],
            );

            return;
        }

        if ($entity === 'cities') {
            $country = Country::query()->where('iso2', strtoupper((string) ($row['country_iso2'] ?? '')))->firstOrFail();
            $state = State::query()
                ->where('country_id', $country->id)
                ->where('name', (string) ($row['state_name'] ?? ''))
                ->firstOrFail();

            if (empty($row['name'])) {
                throw new \InvalidArgumentException('City row requires name.');
            }

            City::query()->updateOrCreate(
                ['country_id' => $country->id, 'state_id' => $state->id, 'name' => $row['name']],
                ['is_active' => true],
            );

            return;
        }

        throw new \InvalidArgumentException("Unsupported location entity [{$entity}].");
    }
}
