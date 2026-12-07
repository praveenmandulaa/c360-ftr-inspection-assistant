<?php
namespace App\Http\Controllers;
use App\Services\{InspectionReader,ProjectAccess,AiDraftClient};
use App\Models\AiExecutionLog;
use Illuminate\Http\Request;
class AiDraftController extends Controller {
    public function draft(Request $request,string $id,InspectionReader $reader,ProjectAccess $access,AiDraftClient $client) {
        $i=$reader->query()->where('reference',$id)->firstOrFail();
        $access->authorize($request->user(),$i->project_id);
        $detail=$reader->serialize($i,true);
        try { $response=$client->draft($detail); }
        catch (\Illuminate\Http\Client\HttpClientException $e) { return response()->json(['inspectionId'=>$id,'result'=>$detail['result'],'engine'=>'manual','suggestion'=>null,'accepted'=>false,'status'=>'unavailable']); }
        foreach($response['calls'] as $call) {
            AiExecutionLog::create(['inspection_id'=>$i->id,'model'=>$call['model'],'prompt_hash'=>$call['prompt_hash'],'input_tokens'=>$call['input_tokens'],'output_tokens'=>$call['output_tokens'],'latency_ms'=>$call['latency_ms'],'validator_outcome'=>'pending']);
        }
        return response()->json(['inspectionId'=>$id,'result'=>$detail['result'],'engine'=>'manual','accepted'=>false,'validationPending'=>true]+$response);
    }
}
