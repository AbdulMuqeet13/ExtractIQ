<?php

namespace App\Policies;

use App\Enums\WebhookDeliveryStatus;
use App\Models\User;
use App\Models\WebhookDelivery;
use Illuminate\Auth\Access\Response;

class WebhookDeliveryPolicy
{
    public function retry(User $user, WebhookDelivery $delivery): Response
    {
        if ($delivery->user_id !== $user->id) {
            return Response::denyAsNotFound();
        }

        return $delivery->status === WebhookDeliveryStatus::Failed
            ? Response::allow()
            : Response::deny('Only failed deliveries can be retried.');
    }
}
