<?php

namespace Modules\FormBuilder\Models;

use App\Enums\SubmissionStatus;
use App\Models\User;
use App\Models\Vendor;
use App\Support\Media\HasMedia;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FormSubmission extends Model
{
    use HasMedia;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'form_id',
        'user_id',
        'vendor_id',
        'data',
        'status',
        'reviewed_by',
        'reviewed_at',
        'note',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'data' => 'array',
            'status' => SubmissionStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
