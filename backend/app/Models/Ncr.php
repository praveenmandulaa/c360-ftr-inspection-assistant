<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Ncr extends Model {
    protected $guarded = ["id"];
    protected $casts = ['cited'=>'array','validator_result'=>'array']; public function inspection() { return $this->belongsTo(Inspection::class); } public function suggestion() { return $this->belongsTo(AiSuggestion::class,'ai_suggestion_id'); } public function author() { return $this->belongsTo(User::class,'user_id'); }
}
