<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Approval extends Model {
    protected $fillable = ['user_id','title','description','document_url','status'];

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function approvers(): HasMany { return $this->hasMany(Approver::class); }
    public function auditLogs(): HasMany { return $this->hasMany(AuditLog::class); }
}
