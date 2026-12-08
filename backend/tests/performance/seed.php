<?php
// Only runnable in the explicitly isolated benchmark Compose project.
require __DIR__.'/../../vendor/autoload.php';
$app=require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
if(getenv('FTR_BENCHMARK')!=='1') throw new RuntimeException('Benchmark environment required');
DB::transaction(function(){
 if(DB::table('inspections')->count()!==7 || DB::table('projects')->count()!==5) throw new RuntimeException('Fresh isolated seed required');
 $now=now(); $template=DB::table('checklist_templates')->first();
 $items=DB::table('checklist_template_items')->where('checklist_template_id',$template->id)->pluck('id')->all();
 if(!$items) throw new RuntimeException('Missing template items');
 for($i=1;$i<=35;$i++) DB::table('projects')->insert(['code'=>sprintf('BENCH%02d',$i),'name'=>'Benchmark project '.$i,'created_at'=>$now,'updated_at'=>$now]);
 $projects=DB::table('projects')->orderBy('id')->pluck('id')->all();
 foreach(DB::table('users')->whereIn('employee_id',['QC001','QA001'])->pluck('id') as $uid) foreach($projects as $pid) DB::table('project_user')->updateOrInsert(['user_id'=>$uid,'project_id'=>$pid],['created_at'=>$now,'updated_at'=>$now]);
 for($start=1;$start<=5000;$start+=100){
  $rows=[]; for($i=$start;$i<$start+100;$i++) $rows[]=['reference'=>sprintf('PERF-%05d',$i),'project_id'=>$projects[($i-1)%40],'checklist_template_id'=>$template->id,'location'=>'Benchmark location','trade'=>'Benchmark trade','inspector'=>'Synthetic inspector','inspected_on'=>'2027-01-11','remarks'=>'Synthetic benchmark only','created_at'=>$now,'updated_at'=>$now];
  DB::table('inspections')->insert($rows);
  $ids=DB::table('inspections')->whereIn('reference',array_column($rows,'reference'))->pluck('id','reference');
  $answers=[]; foreach($rows as $r) foreach($items as $j=>$item) $answers[]=['inspection_id'=>$ids[$r['reference']],'checklist_template_item_id'=>$item,'passed'=>($j!==0 || ((int)substr($r['reference'],5))%2===0),'created_at'=>$now,'updated_at'=>$now];
  foreach(array_chunk($answers,200) as $batch) DB::table('inspection_items')->insert($batch);
 }
});
echo "Seeded 5000 synthetic inspections across 40 projects, week 2027-W02\n";
