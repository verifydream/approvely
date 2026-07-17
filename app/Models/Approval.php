<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model representing an Approval request.
 *
 * @property int $id
 * @property int $user_id
 * @property string $title
 * @property string|null $description
 * @property string|null $document_url
 * @property string $status
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
class Approval extends Model {
    protected $fillable = ['user_id','title','description','document_url','status'];

    /**
     * Get the user that owns the approval request.
     */
    public function user(): BelongsTo { return $this->belongsTo(User::class); }

    /**
     * Get the approvers associated with this approval request.
     */
    public function approvers(): HasMany { return $this->hasMany(Approver::class); }

    /**
     * Get the audit logs for this approval request.
     */
    public function auditLogs(): HasMany { return $this->hasMany(AuditLog::class); }
}
