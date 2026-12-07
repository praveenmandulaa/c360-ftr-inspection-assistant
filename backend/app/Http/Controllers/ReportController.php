<?php
namespace App\Http\Controllers;
use App\Models\{ReportJob,Project};
use App\Jobs\GenerateFtrReport;
use App\Services\{ProjectAccess,ReportBlob};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Cache};
use Illuminate\Support\Str;
class ReportController extends Controller {
    private function view(ReportJob $j): array { return ['jobId'=>$j->public_id,'status'=>$j->status,'attempts'=>(int)$j->attempts,'progress'=>(int)$j->progress,'week'=>$j->week,'project'=>$j->project?->code,'downloadUrl'=>$j->status==='done' && $j->blob_path ? app(ReportBlob::class)->download($j->blob_path):null,'error'=>$j->error]; }
    public function index(Request $r, ProjectAccess $access) {
        $v=$r->validate(['page'=>'nullable|integer|min:1','per_page'=>'nullable|integer|min:1|max:100']);
        $u=$r->user(); $ids=$access->ids($u); $rows=[]; $total=0; $size=(int)($v['per_page']??50); $page=(int)($v['page']??1);
        $q=ReportJob::query()->with('project')->orderByDesc('id');
        if($u->role!=='qa_manager') $q->where('user_id',$u->id);
        foreach($q->lazy(100) as $j) {
            $scope=json_decode($j->scope_ids??'null',true);
            if($j->project_id ? !in_array((int)$j->project_id,$ids,true) : (!is_array($scope)||array_diff($scope,$ids))) continue;
            if($total>=($page-1)*$size && count($rows)<$size) $rows[]=$this->view($j);
            $total++;
        }
        return response()->json(['data'=>$rows,'meta'=>['total'=>$total,'page'=>$page,'last_page'=>max(1,(int)ceil($total/$size))]]);
    }
    public function create(Request $r,ProjectAccess $access) {
        $v=$r->validate(['week'=>['required','regex:/^\d{4}-W(0[1-9]|[1-4][0-9]|5[0-3])$/'],'project'=>'nullable|string|max:40']);
        [$y,$w]=explode('-W',$v['week']); abort_unless((new \DateTimeImmutable())->setISODate((int)$y,(int)$w)->format('o-\WW')===$v['week'],422,'Invalid ISO week');
        $key=$r->header('Idempotency-Key'); abort_unless(is_string($key)&&strlen($key)>0&&strlen($key)<=128,422,'Idempotency-Key required');
        $u=$r->user(); $p=null; if(!empty($v['project']) && strtolower($v['project'])!=='all'){ $p=Project::where('code',$v['project'])->firstOrFail(); $access->authorize($u,$p->id); }
        $scope=$p?[(int)$p->id]:$access->ids($u); $hash=hash('sha256',json_encode([$v['week'],$p?->id]));
        return Cache::store('redis')->lock('ftr-report-create:'.$u->id.':'.hash('sha256',$key),30)->block(10,function() use($u,$p,$v,$key,$hash,$scope,$r){
            $j=ReportJob::where('user_id',$u->id)->where('idempotency_key',$key)->first(); if($j){abort_unless(hash_equals($j->request_hash,$hash),409,'Idempotency key reused with different parameters'); return response()->json($this->view($this->find($r,$j->public_id)),200);}
            $j=ReportJob::create(['public_id'=>(string)Str::uuid(),'user_id'=>$u->id,'project_id'=>$p?->id,'week'=>$v['week'],'idempotency_key'=>$key,'request_hash'=>$hash,'scope_ids'=>json_encode($scope),'status'=>'queued','attempts'=>0,'progress'=>0]);
            try { GenerateFtrReport::dispatch($j->id); } catch(\Throwable $e){ $j->update(['status'=>'failed','error'=>'Queue dispatch failed']); throw $e; }
            return response()->json($this->view($j),202);
        });
    }
    private function find(Request $r,string $id): ReportJob { $j=ReportJob::where('public_id',$id)->firstOrFail(); abort_unless((int)$j->user_id===(int)$r->user()->id || $r->user()->role==='qa_manager',403); if($j->project_id) app(ProjectAccess::class)->authorize($r->user(),$j->project_id); else { $access=app(ProjectAccess::class); $scope=json_decode($j->scope_ids ?? 'null',true); abort_unless(is_array($scope)&&!array_diff($scope,$access->ids($r->user())),403); } return $j; }
    public function show(Request $r,string $id){ return response()->json($this->view($this->find($r,$id))); }
    public function retry(Request $r,string $id){ abort_unless($r->user()->role==='qa_manager',403); $j=$this->find($r,$id); return Cache::store('redis')->lock('ftr-report-run:'.$j->id,30)->block(5,function()use($j){$j->refresh();abort_unless($j->status==='failed',409,'Only failed jobs can be retried');$j->update(['status'=>'queued','progress'=>0,'error'=>null]);try{GenerateFtrReport::dispatch($j->id);}catch(\Throwable $e){$j->update(['status'=>'failed','error'=>'Queue dispatch failed']);throw $e;}return response()->json($this->view($j),202);}); }
}
