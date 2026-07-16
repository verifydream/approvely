<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Approver extends Model {
    protected $fillable = ['approval_id','name','email','phone','status','decided_at','notes'];
    protected $casts = ['decided_at' => 'datetime'];

    public function approval(): BelongsTo { return $this->belongsTo(Approval::class); }
}
