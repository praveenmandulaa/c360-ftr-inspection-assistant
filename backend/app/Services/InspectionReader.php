<?php
namespace App\Services;
use App\Models\Inspection;
class InspectionReader {
    public function query() { return Inspection::query()->select('inspections.*')->selectRaw("CASE WHEN EXISTS (SELECT 1 FROM checklist_template_items t WHERE t.checklist_template_id=inspections.checklist_template_id) AND NOT EXISTS (SELECT 1 FROM checklist_template_items t WHERE t.checklist_template_id=inspections.checklist_template_id AND NOT EXISTS (SELECT 1 FROM inspection_items a WHERE a.inspection_id=inspections.id AND a.checklist_template_item_id=t.id AND a.passed=1)) AND NOT EXISTS (SELECT 1 FROM inspection_items a JOIN checklist_template_items t ON t.id=a.checklist_template_item_id WHERE a.inspection_id=inspections.id AND t.checklist_template_id<>inspections.checklist_template_id) THEN 'PASS' ELSE 'FAIL' END AS derived_result")->with(['project','template.items','items','ncr'])->withCount(['suggestions as has_suggestion','suggestions as has_valid_suggestion'=>fn($q)=>$q->where('valid',true)->whereRaw('ai_suggestions.id = (select max(s2.id) from ai_suggestions s2 where s2.inspection_id = ai_suggestions.inspection_id)')]); }
    public function serialize(Inspection $i, bool $detail=false): array {
        $actual=$i->items->keyBy('checklist_template_item_id');
        $items=$i->template->items->sortBy('id')->map(function($t) use($actual){ $a=$actual->get($t->id); return ['code'=>$t->code,'description'=>$t->description,'critical'=>(bool)$t->critical,'passed'=>$a ? (bool)$a->passed : false,'missing'=>!$a]; })->values();
        $failed=$items->filter(fn($x)=>!$x['passed'])->values();
        $result=$i->derived_result; if(!in_array($result,['PASS','FAIL'],true)) throw new \LogicException('SQL-derived result missing');
        $row=['id'=>$i->reference,'project'=>$i->project->code,'projectName'=>$i->project->name,'activity'=>$i->template->activity,'location'=>$i->location,'trade'=>$i->trade,'inspector'=>$i->inspector,'date'=>$i->inspected_on->format('Y-m-d'),'result'=>$result,'triageStatus'=>$i->ncr?'ncr_raised':($i->has_valid_suggestion?'validated':($i->has_suggestion?'manual_review':'not_started')),'failedCount'=>$failed->count()];
        if($detail) $row+=['remarks'=>$i->remarks,'items'=>$items->all(),'failedItems'=>$failed->all()];
        return $row;
    }
}
