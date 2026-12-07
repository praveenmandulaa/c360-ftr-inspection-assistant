<?php
namespace App\Http\Controllers;
use App\Models\{Inspection,AiSuggestion,AiExecutionLog,AuditLog,Ncr,DefectCategory};
use App\Services\{InspectionReader,ProjectAccess,AiDraftClient,NcrValidator};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class NcrController extends Controller {
    private function error(string $code,int $status) { return response()->json(['code'=>$code,'message'=>$code],$status); }
    public function triage(Request $r,string $id,InspectionReader $reader,ProjectAccess $access,AiDraftClient $client,NcrValidator $validator) {
        $i=$reader->query()->where('reference',$id)->firstOrFail();
        $access->authorize($r->user(),$i->project_id);
        $detail=$reader->serialize($i,true);
        try { $draft=$client->draft($detail); } catch (\Illuminate\Http\Client\HttpClientException $e) { $draft=['suggestion'=>null,'status'=>'unavailable','calls'=>[],'trace'=>[]]; }
        $a=$draft['suggestion']??null;
        $v=$validator->validate($detail,$a,DefectCategory::pluck('name')->all());
        $calls=$draft['calls']??[]; $last=end($calls)?:[];
        $stored=DB::transaction(function() use($i,$r,$draft,$a,$v,$calls,$last,$access) {
            $locked=Inspection::whereKey($i->id)->lockForUpdate()->firstOrFail();
            $access->authorize($r->user(),$locked->project_id);
            $s=AiSuggestion::create(['inspection_id'=>$i->id,'user_id'=>$r->user()->id,'engine'=>$v['valid']?'llm':'manual','model'=>$last['model']??null,'prompt_hash'=>$last['prompt_hash']??null,'suggestion'=>$v['checks'][0]['passed']?$a:null,'trace'=>$draft['trace']??[],'valid'=>$v['valid']]);
            foreach($v['checks'] as $c) $s->checks()->create(['code'=>$c['code'],'passed'=>$c['passed'],'detail'=>$c['detail']]);
            foreach($calls as $call) AiExecutionLog::create(['inspection_id'=>$i->id,'model'=>$call['model'],'prompt_hash'=>$call['prompt_hash'],'input_tokens'=>$call['input_tokens'],'output_tokens'=>$call['output_tokens'],'latency_ms'=>$call['latency_ms'],'validator_outcome'=>$call['status']==='unparseable'?'unparseable':($v['valid']?'valid':'rejected')]);
            AuditLog::create(['user_id'=>$r->user()->id,'event'=>'triage.completed','subject_type'=>'inspection','subject_id'=>$i->reference,'context'=>['suggestionId'=>$s->id,'valid'=>$v['valid'],'checks'=>$v['checks']]]);
            return $s;
        });
        return response()->json(['inspectionId'=>$id,'result'=>$detail['result'],'engine'=>$v['valid']?'llm':'manual','provider'=>$draft['provider']??null,'suggestion'=>$stored->suggestion,'suggestionId'=>$stored->id,'valid'=>$v['valid'],'accepted'=>false,'checks'=>$v['checks'],'trace'=>$draft['trace']??[],'usage'=>$draft['usage']??['inputTokens'=>0,'outputTokens'=>0,'ms'=>0]]);
    }
    public function accept(Request $r,string $id,InspectionReader $reader,ProjectAccess $access,NcrValidator $validator) {
        abort_unless($r->user()->role==='qc_engineer',403,'QC engineer required');
        $input=$r->validate(['suggestionId'=>'sometimes|required|integer|min:1']);
        return DB::transaction(function() use($r,$id,$reader,$access,$validator,$input) {
            $i=Inspection::where('reference',$id)->lockForUpdate()->firstOrFail();
            $access->authorize($r->user(),$i->project_id);
            if(Ncr::where('inspection_id',$i->id)->exists()) return $this->error('NCR_EXISTS',409);
            $s=AiSuggestion::where('inspection_id',$i->id)->latest('id')->first();
            if(!$s || !$s->valid || (isset($input['suggestionId']) && (int)$s->id!==(int)$input['suggestionId'])) return $this->error('TRIAGE_NOT_VALID',409);
            $detail=$reader->serialize($reader->query()->whereKey($i->id)->firstOrFail(),true);
            $v=$validator->validate($detail,$s->suggestion,DefectCategory::pluck('name')->all());
            if(!$v['valid'] || $detail['result']!=='FAIL') return $this->error('TRIAGE_NOT_VALID',409);
            $n=Ncr::create(array_intersect_key($s->suggestion,array_flip(['category','severity','cited','summary','action']))+['inspection_id'=>$i->id,'ai_suggestion_id'=>$s->id,'user_id'=>$r->user()->id,'model'=>$s->model,'prompt_hash'=>$s->prompt_hash,'validator_result'=>$v['checks']]);
            AuditLog::create(['user_id'=>$r->user()->id,'event'=>'ncr.created','subject_type'=>'inspection','subject_id'=>$id,'context'=>['ncrId'=>$n->id,'suggestionId'=>$s->id]]);
            return response()->json(['accepted'=>true,'ncr'=>$n],201);
        });
    }
}
