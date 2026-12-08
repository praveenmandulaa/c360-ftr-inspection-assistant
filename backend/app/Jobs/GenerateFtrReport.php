<?php
namespace App\Jobs;
use App\Models\{ReportJob,Inspection};
use App\Services\{InspectionReader,ProjectAccess,ReportBlob,StreamingReportPdf};
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Carbon\CarbonImmutable;
class GenerateFtrReport implements ShouldQueue {
    use Queueable;
    public int $tries=3; public int $timeout=120;
    public function __construct(public int $reportId) { $this->onConnection('redis'); }
    public function backoff(): array { return [10,30,90]; }
    public function handle(InspectionReader $reader,ProjectAccess $access,ReportBlob $blob): void {
        $lock=Cache::store('redis')->lock('ftr-report-run:'.$this->reportId,180); if (!$lock->get()) { $this->release(15); return; }
        $file=null; $started=microtime(true); if(function_exists('memory_reset_peak_usage')) memory_reset_peak_usage();
        try {
            $job=ReportJob::findOrFail($this->reportId); if ($job->status==='done') return;
            $job->increment('attempts'); $job->update(['status'=>'running','progress'=>0,'error'=>null]);
            $ids=json_decode($job->scope_ids ?? '[]',true); if(array_diff($ids,$access->ids($job->user))) throw new \RuntimeException('Project access revoked'); if ($job->project_id && !in_array((int)$job->project_id,$ids,true)) throw new \RuntimeException('Project access revoked');
            [$year,$week]=explode('-W',$job->week); $start=CarbonImmutable::now()->setISODate((int)$year,(int)$week)->startOfDay();
            $q=$reader->query()->whereIn('project_id',$job->project_id?[(int)$job->project_id]:$ids)->whereBetween('inspected_on',[$start->toDateString(),$start->addDays(6)->toDateString()]);
            $total=(clone $q)->count(); $seen=0; $file=tempnam(sys_get_temp_dir(),'ftr'); $pdf=new StreamingReportPdf($file); $lines=['C360 FTR Inspection Report | '.$job->week,'Project: '.($job->project?->code ?? 'All authorized projects'),''];
            $q->chunkById(100,function($rows) use($reader,$pdf,&$lines,&$seen,$total,$job){ foreach($rows as $i){ $r=$reader->serialize($i); $lines[]=$r['id'].' | '.$r['project'].' | '.$r['date'].' | '.$r['result'].' | Failed: '.$r['failedCount']; foreach(explode("\n",wordwrap($r['activity'].' - '.$r['location'],90,"\n",true)) as $line) $lines[]=$line; $lines[]=''; if(count($lines)>=42){$pdf->page($lines);$lines=['C360 FTR Inspection Report | '.$job->week,''];} $seen++; } $job->update(['progress'=>min(90,(int)(90*$seen/max(1,$total)))]); });
            $lines[]='Total inspections: '.$seen; $pdf->page($lines); $pdf->finish(); $path=$job->public_id.'.pdf'; $blob->upload($path,$file); $job->update(['status'=>'done','progress'=>100,'blob_path'=>$path]);
            error_log('FTR_REPORT_METRICS '.json_encode(['jobId'=>$job->public_id,'rows'=>$seen,'seconds'=>round(microtime(true)-$started,3),'phpPeakBytes'=>memory_get_peak_usage(true),'pdfBytes'=>filesize($file)]));
        } catch(\Throwable $e){ ReportJob::whereKey($this->reportId)->where('status','!=','done')->update(['status'=>'queued','error'=>'Report generation attempt failed']); throw $e; } finally { if($file && is_file($file)) unlink($file); $lock->release(); }
    }
    public function failed(\Throwable $e): void { ReportJob::whereKey($this->reportId)->where('status','!=','done')->update(['status'=>'failed','error'=>'Report generation failed after retries']); }
}
