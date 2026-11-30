<?php

namespace Modules\MediaManager\Policies;

use App\Models\User;
use App\Policies\Concerns\HandlesVendorOwnership;
use Modules\MediaManager\Models\Media;

class MediaPolicy
{
    use HandlesVendorOwnership;

    public function viewAny(User $user): bool
    {
        return $this->authorizeAdminOrVendor($user, 'media.view', 'vendor.media.view');
    }

    public function view(User $user, Media $media): bool
    {
        return $this->authorizeAdminOrVendor($user, 'media.view', 'vendor.media.view', $media);
    }

    public function create(User $user): bool
    {
        return $this->authorizeAdminOrVendor($user, 'media.create', 'vendor.media.create');
    }

    public function delete(User $user, Media $media): bool
    {
        return $this->authorizeAdminOrVendor($user, 'media.delete', 'vendor.media.create', $media);
    }
}
