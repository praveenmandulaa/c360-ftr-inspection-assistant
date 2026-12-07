<?php
namespace App\Http\Controllers;
use App\Models\AiExecutionLog;
use App\Services\ProjectAccess;
use Illuminate\Http\Request;
use Carbon\CarbonImmutable;
class AiUsageController extends Controller {
 public function index(Request $r, ProjectAccess $access) {
  $v=$r->validate(['week'=>['required','regex:/^\d{4}-W(0[1-9]|[1-4][0-9]|5[0-3])$/']]);
  [$y,$w]=explode('-W',$v['week']); $start=CarbonImmutable::now('UTC')->setISODate((int)$y,(int)$w,1)->startOfDay();
  abort_unless($start->format('o-\WW')===$v['week'],422,'Invalid ISO week');
  $q=AiExecutionLog::query()->whereHas('inspection',fn($i)=>$i->whereIn('project_id',$access->ids($r->user())))->where('created_at','>=',$start)->where('created_at','<',$start->addWeek());
  $tot=(clone $q)->selectRaw('COUNT(*) as calls, SUM(CAST(input_tokens AS bigint)) as input_tokens, SUM(CAST(output_tokens AS bigint)) as output_tokens, SUM(CAST(latency_ms AS bigint)) as latency_ms')->first();
  $out=(clone $q)->selectRaw('validator_outcome, COUNT(*) as total')->groupBy('validator_outcome')->pluck('total','validator_outcome');
  return response()->json(['week'=>$v['week'],'basis'=>'call_created_at_utc','calls'=>(int)$tot->calls,'inputTokens'=>(int)$tot->input_tokens,'outputTokens'=>(int)$tot->output_tokens,'latencyMs'=>(int)$tot->latency_ms,'averageLatencyMs'=>$tot->calls?round($tot->latency_ms/$tot->calls,2):0,'validatorOutcomes'=>(object)$out->map(fn($n)=>(int)$n)->all()]);
 }
}
