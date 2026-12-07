<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Models\{Project, ChecklistTemplate, ChecklistTemplateItem, DefectCategory, Inspection, InspectionItem};
class DatabaseSeeder extends Seeder {
    public function run(): void {
        $data = json_decode(file_get_contents(__DIR__.'/ftr-fixtures.json'), true, 512, JSON_THROW_ON_ERROR);
        DB::transaction(function () use ($data) {
            foreach ($data['projects'] as $code=>$name) Project::updateOrCreate(['code'=>$code], ['name'=>$name]);
            foreach ($data['taxonomy'] as $name) DefectCategory::firstOrCreate(['name'=>$name]);
            foreach (['QC001'=>'qc_engineer','QA001'=>'qa_manager'] as $employee=>$role) {
                $user = DB::table('users')->where('employee_id',$employee)->first();
                if (!$user) {
                    $id = DB::table('users')->insertGetId(['employee_id'=>$employee,'role'=>$role,'name'=>$employee,'email'=>strtolower($employee).'@example.test','password'=>Hash::make('demo123'),'created_at'=>now(),'updated_at'=>now()]);
                } else { $id=$user->id; }
                foreach (Project::pluck('id') as $projectId) DB::table('project_user')->updateOrInsert(['user_id'=>$id,'project_id'=>$projectId],['updated_at'=>now(),'created_at'=>now()]);
            }
            foreach ($data['inspections'] as $row) {
                $template=ChecklistTemplate::firstOrCreate(['activity'=>$row['act']]);
                $inspection=Inspection::firstOrCreate(['reference'=>$row['id']],['project_id'=>Project::where('code',$row['p'])->firstOrFail()->id,'checklist_template_id'=>$template->id,'location'=>$row['loc'],'trade'=>$row['trade'],'inspector'=>$row['by'],'inspected_on'=>date('Y-m-d',strtotime($row['date'])),'remarks'=>$row['remarks']]);
                foreach ($row['items'] as [$code,$description,$critical,$passed]) {
                    $item=ChecklistTemplateItem::firstOrCreate(['checklist_template_id'=>$template->id,'code'=>$code],['description'=>$description,'critical'=>(bool)$critical]);
                    InspectionItem::firstOrCreate(['inspection_id'=>$inspection->id,'checklist_template_item_id'=>$item->id],['passed'=>(bool)$passed]);
                }
            }
        });
    }
}
