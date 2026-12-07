<?php
namespace App\Services;
use App\Models\Inspection;
class InspectionReader {
    public function query()
{
    return Inspection::query()
        ->with([
            'project',
            'template.items',
            'items',
            'ncr'
        ])
        ->withCount([
            'suggestions as has_suggestion',
            'suggestions as has_valid_suggestion' => fn($q) =>
                $q->where('valid', true)
        ]);
}
    public function serialize(Inspection $i, bool $detail=false): array {
        $actual=$i->items->keyBy('checklist_template_item_id');
        $items=$i->template->items->sortBy('id')->map(function($t) use($actual){ $a=$actual->get($t->id); return ['code'=>$t->code,'description'=>$t->description,'critical'=>(bool)$t->critical,'passed'=>$a ? (bool)$a->passed : false,'missing'=>!$a]; })->values();
        $failed=$items->filter(fn($x)=>!$x['passed'])->values();
        $result=$items->isNotEmpty() && $failed->isEmpty() && $actual->count()===$items->count() ? 'PASS':'FAIL';
        $row=['id'=>$i->reference,'project'=>$i->project->code,'projectName'=>$i->project->name,'activity'=>$i->template->activity,'location'=>$i->location,'trade'=>$i->trade,'inspector'=>$i->inspector,'date'=>$i->inspected_on->format('Y-m-d'),'result'=>$result,'triageStatus'=>$i->ncr?'ncr_raised':($i->has_valid_suggestion?'validated':($i->has_suggestion?'manual_review':'not_started')),'failedCount'=>$failed->count()];
        if($detail) $row+=['remarks'=>$i->remarks,'items'=>$items->all(),'failedItems'=>$failed->all()];
        return $row;
    }
}
