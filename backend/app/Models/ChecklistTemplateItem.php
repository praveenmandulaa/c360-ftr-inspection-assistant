<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ChecklistTemplateItem extends Model {
    protected $guarded = ["id"];
    protected $casts = ['critical'=>'boolean']; public function template() { return $this->belongsTo(ChecklistTemplate::class,'checklist_template_id'); }
}
