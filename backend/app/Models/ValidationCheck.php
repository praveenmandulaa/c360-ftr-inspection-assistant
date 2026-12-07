<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ValidationCheck extends Model {
    protected $guarded = ["id"];
    protected $casts = ['passed'=>'boolean']; public function suggestion() { return $this->belongsTo(AiSuggestion::class,'ai_suggestion_id'); }
}
