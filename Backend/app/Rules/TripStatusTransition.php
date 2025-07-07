<?php

namespace App\Rules;

use App\Enums\TripStatus;
use App\Models\Trip;
use App\Models\TripCheckpoint;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class TripStatusTransition implements ValidationRule
{
   
    public function __construct(protected Trip $trip , protected ?int $checkpointId = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $currentStatus = $this->trip->status;
        $newStatus = TripStatus::from($value);

        if(!$newStatus){
            $fail('Invalid trip status value.');
            return;
        }

        if (!$this->isValidTransition($currentStatus, $newStatus)) {
            $fail($this->transitionErrorMessage($currentStatus, $newStatus));
            return;
        }

        if ($newStatus === TripStatus::AT_CHECKPOINT && !$this->isValidCheckpoint()) {
            $fail('Invalid checkpoint for this trip.');
        }
        
    }
    protected function isValidTransition(TripStatus $currentStatus , TripStatus $newStatus){
        $allowedTransitions = match ($currentStatus) {
            TripStatus::PENDING => [
                TripStatus::AT_CHECKPOINT,
            ],
            TripStatus::ON_THE_WAY => [
                TripStatus::AT_CHECKPOINT,
                TripStatus::FINISHED,
                TripStatus::CANCELLED
            ],
            TripStatus::AT_CHECKPOINT => [
                TripStatus::ON_THE_WAY,
                TripStatus::FINISHED
            ],
            default => []
        };

        return in_array($newStatus, $allowedTransitions);
    }

    protected function isValidCheckpoint(): bool
    {
        if (!$this->checkpointId) {
            return false;
        }

        return $this->trip->checkpoints()->where('id', $this->checkpointId)->exists();
    }

    protected function isValidCheckpointSequence(): bool
    {
        if (!$this->checkpointId) {
            return false;
        }

        $currentCheckpoint = TripCheckpoint::find($this->checkpointId);
        $allCheckpoints = $this->trip->checkpoints()->orderBy('id')->get();
        $currentIndex = $allCheckpoints->search(fn ($cp) => $cp->id == $this->checkpointId);
        
        if ($currentIndex > 0) {
            $previousCheckpoint = $allCheckpoints[$currentIndex - 1];
            if ($previousCheckpoint->status !== 'completed') {
                return false;
            }
        }
        
        $laterCheckpoints = $allCheckpoints->slice($currentIndex + 1);
        foreach ($laterCheckpoints as $checkpoint) {
            if ($checkpoint->status === 'completed') {
                return false;
            }
        }

        return true;
    }

    protected function transitionErrorMessage(TripStatus $current, TripStatus $new): string
    {
        return sprintf(
            'Cannot change status from %s to %s. Allowed transitions: %s',
            $current->name,
            $new->name,
            implode(', ', $this->getAllowedTransitions($current))
        );
    }

    protected function getAllowedTransitions(TripStatus $status): array
    {
        return array_map(
            fn ($s) => $s->name,
            match ($status) {
                TripStatus::PENDING => [TripStatus::AT_CHECKPOINT],
                TripStatus::ON_THE_WAY => [
                    TripStatus::AT_CHECKPOINT,
                    TripStatus::FINISHED,
                    TripStatus::CANCELLED
                ],
                TripStatus::AT_CHECKPOINT => [
                    TripStatus::ON_THE_WAY,
                    TripStatus::FINISHED
                ],
                default => []
            }
        );
    }

}
