<?php

namespace Modules\Advertisements\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Modules\Advertisements\Models\AdvertisementWorkflowTransition;
use Modules\Advertisements\Models\AdvertisementWorkflowState;
use Modules\Advertisements\Models\AdvertisementWorkflowAudit;
use Modules\Advertisements\Events\AdvertisementSubmitted;
use Modules\Advertisements\Events\AdvertisementApproved;
use Modules\Advertisements\Events\AdvertisementRejected;
use Modules\Advertisements\Events\AdvertisementPublished;
use Modules\Advertisements\Events\AdvertisementPaused;
use Modules\Advertisements\Events\AdvertisementResumed;
use Modules\Advertisements\Events\AdvertisementArchived;

class AdvertisementWorkflowService
{
    public function __construct()
    {
    }

    public function availableTransitions(string $currentState)
    {
        return AdvertisementWorkflowTransition::where('from_state', $currentState)->get();
    }

    public function can(User $user, $advertisement, string $transitionKey): bool
    {
        $transition = AdvertisementWorkflowTransition::where('key', $transitionKey)->first();
        if (! $transition) {
            return false;
        }

        if ($transition->role_required) {
            if (! $this->userHasRole($user, $transition->role_required)) {
                return false;
            }
        }

        return true;
    }

    public function availableTransitionsForAdvertisement($advertisement, ?User $user = null)
    {
        $currentState = $advertisement->state ?? $advertisement->status ?? null;
        if ($currentState instanceof \BackedEnum) {
            $currentState = $currentState->value;
        }

        $transitions = $this->availableTransitions($currentState);

        return $transitions->map(function (AdvertisementWorkflowTransition $transition) use ($advertisement, $user) {
            return [
                'key' => $transition->key,
                'name' => $transition->name,
                'from_state' => $transition->from_state,
                'to_state' => $transition->to_state,
                'role_required' => $transition->role_required,
                'allowed' => $user ? $this->can($user, $advertisement, $transition->key) : ($transition->role_required === null),
            ];
        });
    }

    public function submit($advertisement, ?User $user = null, array $payload = []): bool
    {
        return $this->applyTransition($user, $advertisement, 'submit', $payload);
    }

    public function approve($advertisement, ?User $user = null, array $payload = []): bool
    {
        return $this->applyTransition($user, $advertisement, 'approve', $payload);
    }

    public function reject($advertisement, ?User $user = null, array $payload = []): bool
    {
        return $this->applyTransition($user, $advertisement, 'reject', $payload);
    }

    public function publish($advertisement, ?User $user = null, array $payload = []): bool
    {
        return $this->applyTransition($user, $advertisement, 'publish', $payload);
    }

    public function pause($advertisement, ?User $user = null, array $payload = []): bool
    {
        return $this->applyTransition($user, $advertisement, 'pause', $payload);
    }

    public function resume($advertisement, ?User $user = null, array $payload = []): bool
    {
        return $this->applyTransition($user, $advertisement, 'resume', $payload);
    }

    public function archiveFromPublished($advertisement, ?User $user = null, array $payload = []): bool
    {
        return $this->applyTransition($user, $advertisement, 'archive_from_published', $payload);
    }

    public function archiveFromRejected($advertisement, ?User $user = null, array $payload = []): bool
    {
        return $this->applyTransition($user, $advertisement, 'archive_from_rejected', $payload);
    }

    public function restore($advertisement, ?User $user = null, array $payload = []): bool
    {
        return $this->applyTransition($user, $advertisement, 'restore', $payload);
    }

    public function transition($advertisement, ?User $user = null, string $transitionKey, array $payload = []): bool
    {
        return $this->applyTransition($user, $advertisement, $transitionKey, $payload);
    }

    /**
     * Apply a transition; all transitions must go through here.
     * Records audit log and dispatches events.
     */
    public function applyTransition(?User $user, $advertisement, string $transitionKey, array $payload = []): bool
    {
        $transition = AdvertisementWorkflowTransition::where('key', $transitionKey)->first();
        if (! $transition) {
            throw new \RuntimeException("Unknown transition: {$transitionKey}");
        }

        $oldState = $advertisement->state ?? $advertisement->status ?? null;
        if ($oldState instanceof \BackedEnum) {
            $oldState = $oldState->value;
        }

        if ($oldState !== $transition->from_state) {
            $oldStateValue = is_scalar($oldState) ? $oldState : json_encode($oldState);
            throw new \RuntimeException("Invalid transition from {$oldStateValue} using {$transitionKey}");
        }

        // authorization
        if ($user && $transition->role_required && ! $this->userHasRole($user, $transition->role_required)) {
            throw new \RuntimeException('User not authorized for this transition');
        }

        DB::transaction(function () use ($user, $advertisement, $transition, $payload, $oldState) {
            // update advertisement status/state
            if (property_exists($advertisement, 'state')) {
                $advertisement->state = $transition->to_state;
            }
            if (property_exists($advertisement, 'status')) {
                $advertisement->status = $transition->to_state;
            }
            if (isset($payload['data']) && is_array($payload['data'])) {
                $advertisement->fill($payload['data']);
            }
            $advertisement->save();

            // audit
            AdvertisementWorkflowAudit::create([
                'advertisement_uuid' => $advertisement->uuid,
                'old_state' => $oldState,
                'new_state' => $transition->to_state,
                'user_id' => $user?->id,
                'user_role' => $this->getUserHighestRole($user),
                'action' => $transition->key,
                'reason' => $payload['reason'] ?? null,
                'comment' => $payload['comment'] ?? null,
                'ip' => $payload['ip'] ?? null,
                'device' => $payload['device'] ?? null,
                'extra' => $payload['extra'] ?? null,
            ]);

            // dispatch events by transition key
            $this->dispatchEventForTransition($transition->key, $advertisement, $user, $payload);
        });

        return true;
    }

    protected function getUserHighestRole($user): ?string
    {
        if (! $user) {
            return null;
        }

        if (! Schema::hasTable('roles')) {
            return null;
        }

        try {
            return $user->roles()->pluck('name')->first();
        } catch (\Throwable $e) {
            return null;
        }
    }

    protected function userHasRole(User $user, string $role): bool
    {
        if (! Schema::hasTable('roles')) {
            return false;
        }

        try {
            return $user->hasRole($role);
        } catch (\Throwable $e) {
            return false;
        }
    }

    protected function dispatchEventForTransition(string $key, $advertisement, $user = null, array $payload = []): void
    {
        switch ($key) {
            case 'submit':
                Event::dispatch(new AdvertisementSubmitted($advertisement, $user, $payload));
                break;
            case 'approve':
                Event::dispatch(new AdvertisementApproved($advertisement, $user, $payload));
                break;
            case 'reject':
                Event::dispatch(new AdvertisementRejected($advertisement, $user, $payload));
                break;
            case 'publish':
                Event::dispatch(new AdvertisementPublished($advertisement));
                break;
            case 'pause':
                Event::dispatch(new AdvertisementPaused($advertisement));
                break;
            case 'resume':
                Event::dispatch(new AdvertisementResumed($advertisement));
                break;
            case 'archive_from_published':
            case 'archive_from_rejected':
                Event::dispatch(new AdvertisementArchived($advertisement));
                break;
            default:
                break;
        }
    }
}
