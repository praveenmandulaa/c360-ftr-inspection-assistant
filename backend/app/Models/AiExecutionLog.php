<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AiExecutionLog extends Model {
    protected $guarded = ["id"];
    public function inspection() { return $this->belongsTo(Inspection::class); }
}
