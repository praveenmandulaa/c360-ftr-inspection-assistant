<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class InspectionItem extends Model {
    protected $guarded = ["id"];
    protected $casts = ['passed'=>'boolean']; public function inspection() { return $this->belongsTo(Inspection::class); } public function templateItem() { return $this->belongsTo(ChecklistTemplateItem::class,'checklist_template_item_id'); }
}
