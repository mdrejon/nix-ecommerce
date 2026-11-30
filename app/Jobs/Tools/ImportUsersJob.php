<?php

namespace App\Jobs\Tools;

use App\Enums\TransferStatus;
use App\Enums\UserStatus;
use App\Models\DataTransfer;
use App\Models\Role;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class ImportUsersJob implements ShouldQueue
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

        $total = 0;
        $processed = 0;
        $failed = 0;
        $errors = [];

        try {
            $stream = Storage::disk($transfer->disk)->readStream($transfer->file_path);
            if ($stream === false) {
                throw new \RuntimeException('User import CSV file could not be opened.');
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
                foreach ($headers as $idx => $key) {
                    if ($key !== '') {
                        $assoc[$key] = trim((string) ($row[$idx] ?? ''));
                    }
                }

                $email = strtolower((string) ($assoc['email'] ?? ''));
                $name = (string) ($assoc['name'] ?? '');

                if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL) || $name === '') {
                    $failed++;
                    $errors[] = ['row' => $rowNumber, 'message' => 'Missing or invalid name/email.'];

                    continue;
                }

                try {
                    $user = User::query()->where('email', $email)->first();
                    if ($user === null) {
                        $user = User::query()->create([
                            'name' => $name,
                            'email' => $email,
                            'phone' => $assoc['phone'] ?? null ?: null,
                            'status' => UserStatus::Active,
                            'password' => Hash::make(($assoc['password'] ?? '') !== '' ? $assoc['password'] : Str::random(16)),
                        ]);
                    } else {
                        $user->update([
                            'name' => $name,
                            'phone' => $assoc['phone'] ?? $user->phone,
                        ]);
                    }

                    $roleName = ($assoc['role'] ?? '') !== '' ? $assoc['role'] : 'customer';
                    if (Role::query()->where('name', $roleName)->where('guard_name', 'web')->exists()) {
                        $user->syncRoles([$roleName]);
                    }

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
                'errors' => array_slice($errors, 0, 50),
                'finished_at' => now(),
            ]);
        } catch (Throwable $e) {
            $transfer->update([
                'status' => TransferStatus::Failed,
                'total_rows' => $total,
                'processed_rows' => $processed,
                'failed_rows' => $failed,
                'errors' => [['row' => 0, 'message' => $e->getMessage()]],
                'finished_at' => now(),
            ]);
        }
    }
}
