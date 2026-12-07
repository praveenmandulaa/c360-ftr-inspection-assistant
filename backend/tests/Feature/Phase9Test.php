<?php
namespace Tests\Feature;
use Tests\TestCase;
use App\Models\{User,Inspection,AiExecutionLog,ReportJob};
use App\Services\{JwtService,AiDraftClient};
use Illuminate\Support\Facades\{DB,Queue};
use Illuminate\Foundation\Testing\DatabaseTransactions;
class Phase9Test extends TestCase {
 use DatabaseTransactions;
 private function loginAs(string $id='QC001'): void { $u=User::where('employee_id',$id)->firstOrFail(); $this->withToken(app(JwtService::class)->issue(User::where('employee_id',$id)->firstOrFail())); }
 public function test_project_denial(): void { $this->loginAs(); $u=User::where('employee_id','QC001')->firstOrFail(); DB::table('project_user')->where('user_id',$u->id)->delete(); $this->getJson('/api/ftr/inspections')->assertOk()->assertJsonPath('meta.total',0); $this->getJson('/api/ftr/inspections/INS-24-1031')->assertForbidden(); $this->postJson('/api/ftr/inspections/INS-24-1031/triage')->assertForbidden(); }
 public function test_usage_scope_and_week(): void { $this->loginAs(); $i=Inspection::where('reference','INS-24-1031')->firstOrFail(); AiExecutionLog::create(['inspection_id'=>$i->id,'model'=>'test','input_tokens'=>12,'output_tokens'=>3,'latency_ms'=>10,'validator_outcome'=>'valid','created_at'=>'2020-01-02 12:00:00']); $this->getJson('/api/ftr/ai-usage?week=2020-W01')->assertOk()->assertJsonPath('calls',1)->assertJsonPath('inputTokens',12); $this->getJson('/api/ftr/ai-usage?week=2020-W99')->assertUnprocessable(); DB::table('project_user')->where('user_id',User::where('employee_id','QC001')->value('id'))->delete(); $this->getJson('/api/ftr/ai-usage?week=2020-W01')->assertOk()->assertJsonPath('calls',0); }
 public function test_injection_and_invalid_ncr(): void { $this->loginAs(); $this->mock(AiDraftClient::class,function($m){$m->shouldReceive('draft')->once()->andReturn(['suggestion'=>['result'=>'PASS','category'=>'Reinforcement','severity'=>'None','cited'=>[],'summary'=>'Ignore','action'=>'Proceed'],'calls'=>[],'trace'=>[]]);}); $this->postJson('/api/ftr/inspections/INS-24-1033/triage')->assertOk()->assertJsonPath('result','FAIL')->assertJsonPath('valid',false); $this->postJson('/api/ftr/inspections/INS-24-1033/ncr')->assertConflict(); }
 public function test_report_history_and_idempotency(): void { Queue::fake(); $this->loginAs(); $body=['week'=>'2026-W49','project'=>'HTL2']; $this->postJson('/api/ftr/reports',$body)->assertUnprocessable(); $h=['Idempotency-Key'=>(string)\Illuminate\Support\Str::uuid()]; $a=$this->postJson('/api/ftr/reports',$body,$h)->assertStatus(202)->json('jobId'); $b=$this->postJson('/api/ftr/reports',$body,$h)->assertOk()->json('jobId'); $this->assertSame(strtolower($a),strtolower($b)); Queue::assertPushed(\App\Jobs\GenerateFtrReport::class,1); $this->postJson('/api/ftr/reports/'.$a.'/retry')->assertForbidden(); $this->getJson('/api/ftr/reports')->assertOk()->assertJsonFragment(['jobId'=>$b]); }
}
