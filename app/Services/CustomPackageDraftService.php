<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\CustomPackageDraft;
use App\Models\CustomPackageSave;

class CustomPackageDraftService
{
    /**
     * @param  array<string, mixed>  $builderState
     */
    public function store(Customer $customer, array $builderState): CustomPackageDraft
    {
        return CustomPackageDraft::updateOrCreate(
            ['customer_id' => $customer->id],
            [
                'builder_state' => $builderState,
                'expires_at' => now()->addDays(CustomPackageSave::VALID_DAYS),
            ]
        );
    }

    public function activeFor(?Customer $customer): ?CustomPackageDraft
    {
        if (! $customer) {
            return null;
        }

        return CustomPackageDraft::query()
            ->where('customer_id', $customer->id)
            ->active()
            ->first();
    }

    public function forget(?Customer $customer): void
    {
        if ($customer) {
            CustomPackageDraft::query()->where('customer_id', $customer->id)->delete();
        }
    }

    /**
     * Builder state to resume from. A travel date that has passed sends the
     * customer back to the enquiry step to pick a new one.
     *
     * @return array<string, mixed>|null
     */
    public function restorePayload(?Customer $customer): ?array
    {
        $draft = $this->activeFor($customer);
        if (! $draft) {
            return null;
        }

        $state = $draft->builder_state;
        $travelDate = $state['travelDate'] ?? null;
        $dateExpired = $travelDate !== null && $travelDate < now()->toDateString();
        if ($dateExpired) {
            $state['step'] = 'enquiry';
            $state['travelDate'] = null;
        }

        return [
            'builder_state' => $state,
            'date_expired' => $dateExpired,
        ];
    }
}
