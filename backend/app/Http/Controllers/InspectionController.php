<?php
namespace App\Http\Controllers;
use App\Services\{InspectionReader,ProjectAccess};
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Carbon\CarbonImmutable;
class InspectionController extends Controller {
    public function index(Request $request, InspectionReader $reader, ProjectAccess $access) {
        $v=$request->validate(['week'=>['nullable','regex:/^[0-9]{4}-W(0[1-9]|[1-4][0-9]|5[0-3])$/'],'project'=>['nullable','string','max:16'],'page'=>['nullable','integer','min:1'],'per_page'=>['nullable','integer','min:1','max:100']]);
        $q=$reader->query()->whereIn('project_id',$access->ids($request->user()));
        if(!empty($v['week'])) { [$year,$week]=explode('-W',$v['week']); $start=CarbonImmutable::now('UTC')->setISODate((int)$year,(int)$week,1)->startOfDay(); if($start->format('o-\WW')!==$v['week']) throw ValidationException::withMessages(['week'=>'Invalid ISO week']); $q->whereBetween('inspected_on',[$start->toDateString(),$start->addDays(6)->toDateString()]); }
        if(!empty($v['project'])) $q->whereHas('project',fn($p)=>$p->where('code',$v['project']));
        $page=$q->orderBy('inspected_on')->orderBy('id')->paginate($v['per_page']??50);
        return response()->json(['data'=>$page->getCollection()->map(fn($i)=>$reader->serialize($i))->values(),'meta'=>['total'=>$page->total(),'page'=>$page->currentPage(),'per_page'=>$page->perPage(),'last_page'=>$page->lastPage()]]);
    }
    public function show(Request $request,string $id,InspectionReader $reader,ProjectAccess $access) {
        $i=$reader->query()->where('reference',$id)->firstOrFail();
        if(!$access->allows($request->user(),$i->project_id)) return response()->json(['code'=>'FORBIDDEN','message'=>'Project access denied'],403);
        return response()->json($reader->serialize($i,true));
    }
}
