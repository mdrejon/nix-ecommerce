<?php

namespace App\Services\Payments;

readonly class PaymentResult
{
    public const STATUS_REDIRECT = 'redirect';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_PENDING = 'pending';

    public const STATUS_FAILED = 'failed';

    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public string $status,
        public ?string $redirectUrl = null,
        public ?string $gatewayReference = null,
        public ?string $orderNumber = null,
        public ?int $paymentId = null,
        public ?string $message = null,
        public array $payload = [],
        public ?float $amountCharged = null,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function redirect(
        string $redirectUrl,
        ?string $gatewayReference = null,
        ?string $orderNumber = null,
        array $payload = [],
    ): self {
        return new self(
            status: self::STATUS_REDIRECT,
            redirectUrl: $redirectUrl,
            gatewayReference: $gatewayReference,
            orderNumber: $orderNumber,
            payload: $payload,
        );
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function completed(
        ?string $gatewayReference = null,
        ?string $orderNumber = null,
        ?int $paymentId = null,
        ?float $amountCharged = null,
        array $payload = [],
        ?string $message = null,
    ): self {
        return new self(
            status: self::STATUS_COMPLETED,
            gatewayReference: $gatewayReference,
            orderNumber: $orderNumber,
            paymentId: $paymentId,
            message: $message,
            payload: $payload,
            amountCharged: $amountCharged,
        );
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function pending(
        ?string $gatewayReference = null,
        ?string $orderNumber = null,
        ?int $paymentId = null,
        ?string $message = null,
        array $payload = [],
    ): self {
        return new self(
            status: self::STATUS_PENDING,
            gatewayReference: $gatewayReference,
            orderNumber: $orderNumber,
            paymentId: $paymentId,
            message: $message,
            payload: $payload,
        );
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function failed(
        string $message,
        ?string $gatewayReference = null,
        ?string $orderNumber = null,
        ?int $paymentId = null,
        array $payload = [],
    ): self {
        return new self(
            status: self::STATUS_FAILED,
            gatewayReference: $gatewayReference,
            orderNumber: $orderNumber,
            paymentId: $paymentId,
            message: $message,
            payload: $payload,
        );
    }

    public function isRedirect(): bool
    {
        return $this->status === self::STATUS_REDIRECT && $this->redirectUrl !== null;
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isFailed(): bool
    {
        return $this->status === self::STATUS_FAILED;
    }
}
