<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AiSuggestion extends Model {
    protected $guarded = ["id"];
    protected $casts = ['suggestion'=>'array','trace'=>'array','valid'=>'boolean']; public function inspection() { return $this->belongsTo(Inspection::class); } public function checks() { return $this->hasMany(ValidationCheck::class); }
}
