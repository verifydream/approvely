<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Model representing an Approver for a specific Approval request.
 *
 * @property int $id
 * @property int $approval_id
 * @property string $name
 * @property string|null $email
 * @property string|null $phone
 * @property string $status
 * @property \Illuminate\Support\Carbon|null $decided_at
 * @property string|null $notes
 * @property string|null $token
 * @property \Illuminate\Support\Carbon|null $expires_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
class Approver extends Model {
    protected $fillable = ['approval_id','name','email','phone','status','decided_at','notes','token','expires_at'];
    protected $casts = ['decided_at' => 'datetime', 'expires_at' => 'datetime'];

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($approver) {
            if (empty($approver->token)) {
                $approver->token = Str::random(32);
                $approver->expires_at = now()->addDays(7); // Add expiry date, default 7 days
            }
        });
    }

    /**
     * Get the approval request that owns the approver.
     */
    public function approval(): BelongsTo { return $this->belongsTo(Approval::class); }
}
