<?php
namespace App\Services;
use App\Models\User;
use Illuminate\Support\Facades\DB;
class ProjectAccess {
    public function ids(User $user): array { return DB::table('project_user')->where('user_id',$user->id)->pluck('project_id')->map(fn($id)=>(int)$id)->all(); }
    public function allows(User $user, int $projectId): bool { return DB::table('project_user')->where('user_id',$user->id)->where('project_id',$projectId)->exists(); }
    public function authorize(User $user, int $projectId): void { abort_unless($this->allows($user,$projectId),403,'Project access denied'); }
}
