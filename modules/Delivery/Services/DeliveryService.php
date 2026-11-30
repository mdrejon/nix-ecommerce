<?php

namespace Modules\Delivery\Services;

use App\Contracts\DeliveryDirectory;
use App\Enums\DeliveryAssignmentStatus;
use App\Enums\LicenseStatus;
use App\Enums\OrderStatusType;
use App\Enums\Panel;
use App\Enums\PaymentStatus;
use App\Enums\TransactionType;
use App\Enums\UserStatus;
use App\Models\Order;
use App\Models\OrderStatus;
use App\Models\Role;
use App\Models\SubOrder;
use App\Models\User;
use App\Services\Finance\WalletService;
use App\Services\Sales\OrderService;
use App\Services\Sales\OrderStateMachine;
use App\Support\Settings\SettingsRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Delivery\Models\DeliveryAssignment;
use Modules\Delivery\Models\DeliveryMan;

class DeliveryService implements DeliveryDirectory
{
    public function __construct(
        protected SettingsRepository $settings,
        protected OrderService $orders,
        protected OrderStateMachine $stateMachine,
        protected WalletService $wallets,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createDeliveryMan(array $data): DeliveryMan
    {
        return DB::transaction(function () use ($data): DeliveryMan {
            $role = Role::firstOrCreate(
                ['name' => 'delivery-man', 'guard_name' => 'web'],
                ['display_name' => 'Delivery Man', 'panel' => Panel::Delivery, 'is_system' => true],
            );

            $user = User::query()->create([
                'name' => (string) $data['name'],
                'email' => (string) $data['email'],
                'phone' => $data['phone'] ?? null,
                'gender' => $data['gender'] ?? null,
                'status' => UserStatus::Active,
                'password' => Hash::make((string) ($data['password'] ?? Str::random(16))),
            ]);
            $user->assignRole($role);

            $deliveryMan = DeliveryMan::query()->create([
                'user_id' => $user->id,
                'vendor_id' => ! empty($data['vendor_id']) ? (int) $data['vendor_id'] : null,
                'address' => $data['address'] ?? null,
                'license_number' => $data['license_number'] ?? null,
                'license_status' => LicenseStatus::from((string) ($data['license_status'] ?? LicenseStatus::Pending->value)),
                'commission_flat' => isset($data['commission_flat']) && $data['commission_flat'] !== '' ? round((float) $data['commission_flat'], 2) : null,
                'commission_percent' => isset($data['commission_percent']) && $data['commission_percent'] !== '' ? (float) $data['commission_percent'] : null,
                'is_active' => (bool) ($data['is_active'] ?? true),
            ]);

            $this->wallets->walletFor($user);

            return $deliveryMan->fresh(['user', 'vendor']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateDeliveryMan(DeliveryMan $deliveryMan, array $data): DeliveryMan
    {
        return DB::transaction(function () use ($deliveryMan, $data): DeliveryMan {
            $user = $deliveryMan->user;
            if ($user !== null) {
                $userUpdates = [
                    'name' => $data['name'] ?? $user->name,
                    'email' => $data['email'] ?? $user->email,
                    'phone' => array_key_exists('phone', $data) ? $data['phone'] : $user->phone,
                    'gender' => array_key_exists('gender', $data) ? $data['gender'] : $user->gender,
                ];

                if (! empty($data['password'])) {
                    $userUpdates['password'] = Hash::make((string) $data['password']);
                }

                $user->update($userUpdates);
            }

            $deliveryMan->update([
                'vendor_id' => array_key_exists('vendor_id', $data)
                    ? (! empty($data['vendor_id']) ? (int) $data['vendor_id'] : null)
                    : $deliveryMan->vendor_id,
                'address' => array_key_exists('address', $data) ? $data['address'] : $deliveryMan->address,
                'license_number' => array_key_exists('license_number', $data) ? $data['license_number'] : $deliveryMan->license_number,
                'license_status' => isset($data['license_status'])
                    ? LicenseStatus::from((string) $data['license_status'])
                    : $deliveryMan->license_status,
                'commission_flat' => array_key_exists('commission_flat', $data)
                    ? ($data['commission_flat'] !== null && $data['commission_flat'] !== '' ? round((float) $data['commission_flat'], 2) : null)
                    : $deliveryMan->commission_flat,
                'commission_percent' => array_key_exists('commission_percent', $data)
                    ? ($data['commission_percent'] !== null && $data['commission_percent'] !== '' ? (float) $data['commission_percent'] : null)
                    : $deliveryMan->commission_percent,
                'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $deliveryMan->is_active,
            ]);

            return $deliveryMan->fresh(['user', 'vendor']);
        });
    }

    public function assign(SubOrder $subOrder, DeliveryMan $deliveryMan, ?User $actor = null, ?string $note = null): DeliveryAssignment
    {
        return DB::transaction(function () use ($subOrder, $deliveryMan, $actor, $note): DeliveryAssignment {
            if (! $deliveryMan->is_active) {
                throw ValidationException::withMessages([
                    'delivery_man_id' => __('Selected delivery man is inactive.'),
                ]);
            }

            if ($deliveryMan->vendor_id !== null && (int) $deliveryMan->vendor_id !== (int) $subOrder->vendor_id) {
                throw ValidationException::withMessages([
                    'delivery_man_id' => __('Delivery man belongs to a different vendor.'),
                ]);
            }

            $existingActive = DeliveryAssignment::query()
                ->where('sub_order_id', $subOrder->id)
                ->whereNotIn('status', [
                    DeliveryAssignmentStatus::Failed->value,
                    DeliveryAssignmentStatus::Cancelled->value,
                ])
                ->lockForUpdate()
                ->first();

            if ($existingActive !== null) {
                throw ValidationException::withMessages([
                    'sub_order_id' => __('An active delivery assignment already exists for this sub-order.'),
                ]);
            }

            $subOrder->loadMissing('order');
            $order = $subOrder->order;
            $isCodUnpaid = $order !== null
                && $order->payment_method === 'cod'
                && $order->payment_status !== PaymentStatus::Paid;

            $codAmount = $isCodUnpaid ? round((float) $subOrder->grand_total, 2) : 0.0;
            $commission = $this->calculateCommission($deliveryMan, $subOrder);

            return DeliveryAssignment::query()->create([
                'sub_order_id' => $subOrder->id,
                'delivery_man_id' => $deliveryMan->id,
                'status' => DeliveryAssignmentStatus::Assigned,
                'cod_amount' => $codAmount,
                'collected_amount' => 0.00,
                'commission' => $commission,
                'assigned_by' => $actor?->id,
                'assigned_at' => now(),
                'note' => $note,
            ])->fresh(['subOrder.order', 'deliveryMan.user']);
        });
    }

    public function updateStatus(
        DeliveryAssignment $assignment,
        DeliveryAssignmentStatus $targetStatus,
        ?User $actor = null,
        ?float $collectedAmount = null,
        ?string $note = null,
    ): DeliveryAssignment {
        return DB::transaction(function () use ($assignment, $targetStatus, $actor, $collectedAmount, $note): DeliveryAssignment {
            $locked = DeliveryAssignment::query()
                ->where('id', $assignment->id)
                ->with(['subOrder.status', 'subOrder.order', 'deliveryMan.user'])
                ->lockForUpdate()
                ->firstOrFail();

            $allowed = match ($locked->status) {
                DeliveryAssignmentStatus::Assigned => [
                    DeliveryAssignmentStatus::Accepted,
                    DeliveryAssignmentStatus::PickedUp,
                    DeliveryAssignmentStatus::Cancelled,
                ],
                DeliveryAssignmentStatus::Accepted => [
                    DeliveryAssignmentStatus::PickedUp,
                    DeliveryAssignmentStatus::Cancelled,
                ],
                DeliveryAssignmentStatus::PickedUp => [
                    DeliveryAssignmentStatus::OnTheWay,
                    DeliveryAssignmentStatus::Delivered,
                    DeliveryAssignmentStatus::Failed,
                ],
                DeliveryAssignmentStatus::OnTheWay => [
                    DeliveryAssignmentStatus::Delivered,
                    DeliveryAssignmentStatus::Failed,
                ],
                default => [],
            };

            if (! in_array($targetStatus, $allowed, true)) {
                throw ValidationException::withMessages([
                    'status' => __('Delivery transition from :from to :to is not permitted.', [
                        'from' => $locked->status->label(),
                        'to' => $targetStatus->label(),
                    ]),
                ]);
            }

            $updates = ['status' => $targetStatus];
            if ($note !== null && trim($note) !== '') {
                $updates['note'] = trim($note);
            }

            if ($targetStatus === DeliveryAssignmentStatus::PickedUp) {
                $updates['picked_up_at'] = $locked->picked_up_at ?? now();
            }

            if ($targetStatus === DeliveryAssignmentStatus::Delivered) {
                $updates['delivered_at'] = $locked->delivered_at ?? now();

                if ((float) $locked->cod_amount > 0) {
                    $collected = $collectedAmount !== null ? round($collectedAmount, 2) : (float) $locked->cod_amount;
                    if ($collected < (float) $locked->cod_amount) {
                        throw ValidationException::withMessages([
                            'collected_amount' => __('Collected COD amount must be at least :amount.', [
                                'amount' => number_format((float) $locked->cod_amount, 2),
                            ]),
                        ]);
                    }
                    $updates['collected_amount'] = $collected;
                }
            }

            $locked->forceFill($updates)->save();

            // Sync sub-order status (picked_up -> shipped, delivered -> delivered)
            $subOrder = $locked->subOrder;
            if ($subOrder !== null) {
                if ($targetStatus === DeliveryAssignmentStatus::PickedUp) {
                    $this->transitionSubOrder($subOrder, OrderStatusType::Shipped, $actor, __('Picked up by delivery man.'));
                } elseif ($targetStatus === DeliveryAssignmentStatus::Delivered) {
                    $this->transitionSubOrder($subOrder, OrderStatusType::Delivered, $actor, __('Delivered by delivery man.'));

                    $order = $subOrder->order;
                    if ($order !== null && $order->payment_method === 'cod' && (float) $locked->cod_amount > 0) {
                        $allDelivered = $order->subOrders()->with('status')->get()->every(
                            fn (SubOrder $s): bool => in_array($s->status?->type, [OrderStatusType::Delivered, OrderStatusType::Completed], true)
                        );
                        if ($allDelivered && $order->payment_status !== PaymentStatus::Paid) {
                            $this->orders->markPaid($order, $actor);
                        }
                    }
                }
            }

            // Credit delivery man's wallet commission upon successful delivery
            if ($targetStatus === DeliveryAssignmentStatus::Delivered && (float) $locked->commission > 0) {
                $deliveryUser = $locked->deliveryMan?->user;
                if ($deliveryUser !== null) {
                    $this->wallets->credit(
                        owner: $deliveryUser,
                        amount: (float) $locked->commission,
                        type: TransactionType::DeliveryCommission,
                        description: __('Delivery commission for sub-order :number', [
                            'number' => $subOrder?->number ?? (string) $locked->sub_order_id,
                        ]),
                        reference: $locked,
                        actor: $actor,
                    );
                }
            }

            return $locked->fresh(['subOrder.order', 'subOrder.status', 'deliveryMan.user']);
        });
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function availableDeliveryMen(?int $vendorId = null): array
    {
        return DeliveryMan::query()
            ->with('user:id,name,phone,email')
            ->where('is_active', true)
            ->when(
                $vendorId !== null,
                fn ($q) => $q->where(fn ($sub) => $sub->whereNull('vendor_id')->orWhere('vendor_id', $vendorId)),
            )
            ->orderBy('id')
            ->get()
            ->map(fn (DeliveryMan $dm): array => [
                'id' => $dm->id,
                'user_id' => $dm->user_id,
                'name' => $dm->user?->name ?? '',
                'phone' => $dm->user?->phone,
                'vendor_id' => $dm->vendor_id,
                'license_status' => $dm->license_status->value,
            ])
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function assignmentsForOrder(Order $order): array
    {
        $subOrderIds = $order->subOrders()->pluck('id')->all();
        if ($subOrderIds === []) {
            return [];
        }

        return DeliveryAssignment::query()
            ->with('deliveryMan.user:id,name,phone')
            ->whereIn('sub_order_id', $subOrderIds)
            ->orderByDesc('id')
            ->get()
            ->groupBy('sub_order_id')
            ->map(function ($group): array {
                /** @var DeliveryAssignment $latest */
                $latest = $group->first();

                return [
                    'id' => $latest->id,
                    'sub_order_id' => $latest->sub_order_id,
                    'delivery_man_id' => $latest->delivery_man_id,
                    'delivery_man_name' => $latest->deliveryMan?->user?->name,
                    'delivery_man_phone' => $latest->deliveryMan?->user?->phone,
                    'status' => [
                        'value' => $latest->status->value,
                        'label' => $latest->status->label(),
                        'color' => $latest->status->color(),
                    ],
                    'cod_amount' => (float) $latest->cod_amount,
                    'collected_amount' => (float) $latest->collected_amount,
                    'commission' => (float) $latest->commission,
                ];
            })
            ->all();
    }

    protected function calculateCommission(DeliveryMan $deliveryMan, SubOrder $subOrder): float
    {
        $flat = $deliveryMan->commission_flat !== null
            ? (float) $deliveryMan->commission_flat
            : (float) $this->settings->get('delivery.commission_flat', 0);

        $percent = $deliveryMan->commission_percent !== null
            ? (float) $deliveryMan->commission_percent
            : (float) $this->settings->get('delivery.commission_percentage', 0);

        return round($flat + ((float) $subOrder->grand_total * ($percent / 100)), 2);
    }

    protected function transitionSubOrder(SubOrder $subOrder, OrderStatusType $targetType, ?User $actor, string $note): void
    {
        $subOrder->refresh();
        $subOrder->load('status');

        $currentType = $subOrder->status?->type;
        if ($currentType === $targetType) {
            return;
        }

        if ($currentType !== null && ! $this->stateMachine->canTransition($currentType, $targetType)) {
            return;
        }

        $targetStatus = OrderStatus::query()
            ->where('type', $targetType->value)
            ->orderBy('sort_order')
            ->first();

        if ($targetStatus !== null) {
            $this->orders->changeSubOrderStatus($subOrder, $targetStatus, $actor, $note, false);
        }
    }
}
