<?php

namespace App\Models;

use App\Enums\SubscriberStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Subscriber extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'email',
        'status',
        'token',
        'source',
        'ip',
        'subscribed_at',
        'unsubscribed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => SubscriberStatus::class,
            'subscribed_at' => 'datetime',
            'unsubscribed_at' => 'datetime',
        ];
    }

    /**
     * Idempotently subscribe or re-subscribe an email address, keeping a single row.
     */
    public static function subscribeOrResubscribe(string $email, ?string $source = null, ?string $ip = null): self
    {
        $normalizedEmail = strtolower(trim($email));

        return DB::transaction(function () use ($normalizedEmail, $source, $ip): self {
            $subscriber = static::query()->firstOrNew([
                'email' => $normalizedEmail,
            ]);

            if (! is_string($subscriber->token) || $subscriber->token === '') {
                $subscriber->token = Str::random(40);
            }

            $subscriber->status = SubscriberStatus::Subscribed;
            $subscriber->source = $source ?? $subscriber->source;
            $subscriber->ip = $ip ?? $subscriber->ip;
            $subscriber->subscribed_at = $subscriber->subscribed_at ?? now();
            $subscriber->unsubscribed_at = null;
            $subscriber->save();

            return $subscriber;
        });
    }

    public function unsubscribe(): void
    {
        $this->update([
            'status' => SubscriberStatus::Unsubscribed,
            'unsubscribed_at' => now(),
        ]);
    }
}
