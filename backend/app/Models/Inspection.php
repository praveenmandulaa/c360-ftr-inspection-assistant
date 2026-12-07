<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Inspection extends Model {
    protected $guarded = ["id"];
    protected $casts = ['inspected_on'=>'date']; public function project() { return $this->belongsTo(Project::class); } public function template() { return $this->belongsTo(ChecklistTemplate::class,'checklist_template_id'); } public function items() { return $this->hasMany(InspectionItem::class); } public function suggestions() { return $this->hasMany(AiSuggestion::class); } public function ncr() { return $this->hasOne(Ncr::class); } public function getResultAttribute(): string { $items = $this->items; return $items->isNotEmpty() && $items->count() === $this->template->items()->count() && $items->every(fn($item) => $item->passed && $item->templateItem->checklist_template_id === $this->checklist_template_id) ? 'PASS' : 'FAIL'; }
}
