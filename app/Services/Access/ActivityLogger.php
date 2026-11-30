<?php

namespace App\Services\Access;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;

class ActivityLogger
{
    /**
     * Record an audit log entry.
     *
     * @param  array<string, mixed>  $properties
     */
    public function log(
        string $action,
        ?Model $subject = null,
        array $properties = [],
        ?int $userId = null,
        ?int $vendorId = null,
    ): ActivityLog {
        $request = app()->bound('request') ? request() : null;
        $resolvedUserId = $userId ?? auth()->id();

        if ($vendorId === null && $subject !== null && isset($subject->vendor_id)) {
            $vendorId = (int) $subject->vendor_id;
        }

        return ActivityLog::create([
            'user_id' => $resolvedUserId,
            'vendor_id' => $vendorId,
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'properties' => $properties === [] ? null : $properties,
            'ip' => $request?->ip(),
            'user_agent' => $request?->userAgent() ? substr((string) $request->userAgent(), 0, 255) : null,
            'created_at' => now(),
        ]);
    }
}
