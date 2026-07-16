<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model {
    protected $fillable = ['approval_id','action','actor','details'];
    public $timestamps = false;

    public function approval(): BelongsTo { return $this->belongsTo(Approval::class); }
}
