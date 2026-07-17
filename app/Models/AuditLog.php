<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model {
    protected $fillable = ['approval_id','action','actor','details','ip_address','user_agent'];
}
