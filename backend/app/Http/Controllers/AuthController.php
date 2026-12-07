<?php
namespace App\Http\Controllers;
use App\Models\User;
use App\Services\{JwtService,ProjectAccess};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
class AuthController extends Controller {
    public function login(Request $request, JwtService $jwt, ProjectAccess $access) {
        $request->merge(['employee_id'=>$request->input('employee_id',$request->input('employeeId'))]);
        $data=$request->validate(['employee_id'=>'required|string|max:40','password'=>'required|string|max:255']);
        $user=User::where('employee_id',$data['employee_id'])->first();
        // Dummy bcrypt hash prevents a fast failure for unknown accounts.
        $valid=Hash::check($data['password'],$user?->password ?? '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');
        if (!$user || !$valid || !in_array($user->role,['qc_engineer','qa_manager'],true)) return response()->json(['message'=>'Invalid credentials'],401);
        return response()->json(['token'=>$jwt->issue($user),'token_type'=>'Bearer','expires_in'=>3600,'user'=>$this->profile($user,$access)]);
    }
    public function me(Request $request, ProjectAccess $access) { return response()->json(['user'=>$this->profile($request->user(),$access)]); }
    private function profile(User $user, ProjectAccess $access): array { return ['id'=>$user->id,'employee_id'=>$user->employee_id,'name'=>$user->name,'role'=>$user->role,'project_ids'=>$access->ids($user)]; }
}
