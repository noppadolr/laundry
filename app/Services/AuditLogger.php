<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class AuditLogger
{
    /**
     * Attributes that must never be written to the audit log.
     */
    private const HIDDEN = ['password', 'remember_token', 'qr_token', 'created_at', 'updated_at'];

    /**
     * Record an explicit change.
     *
     * @param  array<string, mixed>  $oldValues
     * @param  array<string, mixed>  $newValues
     */
    public function record(
        ?User $actor,
        Model $subject,
        string $action,
        array $oldValues = [],
        array $newValues = [],
        ?string $reason = null,
    ): AuditLog {
        $log = new AuditLog([
            'user_id' => $actor?->id,
            'action' => $action,
            'old_values' => array_diff_key($oldValues, array_flip(self::HIDDEN)),
            'new_values' => array_diff_key($newValues, array_flip(self::HIDDEN)),
            'reason' => $reason,
        ]);
        $log->auditable()->associate($subject);
        $log->save();

        return $log;
    }

    /**
     * Save a model and record the attributes that changed. Nothing is recorded when nothing changed.
     */
    public function save(?User $actor, Model $subject, string $action, ?string $reason = null): void
    {
        $isNew = ! $subject->exists;
        $original = $subject->getRawOriginal();
        $subject->save();

        $changes = $isNew ? $subject->getAttributes() : $subject->getChanges();

        if ($changes === []) {
            return;
        }

        $this->record($actor, $subject, $action, array_intersect_key($original, $changes), $changes, $reason);
    }
}
