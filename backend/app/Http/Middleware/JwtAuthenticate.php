<?php
namespace App\Http\Middleware;
use App\Models\User;
use App\Services\JwtService;
use Closure;
use Illuminate\Http\Request;
class JwtAuthenticate {
    public function handle(Request $request, Closure $next) {
        $token=$request->bearerToken();
        if (!$token) return response()->json(['message'=>'Unauthenticated'],401);
        try { $id=app(JwtService::class)->subject($token); } catch (\UnexpectedValueException $e) { return response()->json(['message'=>'Invalid or expired token'],401); }
        $user=User::find($id);
        if (!$user || !in_array($user->role,['qc_engineer','qa_manager'],true)) return response()->json(['message'=>'Unauthenticated'],401);
        auth()->setUser($user);
        $request->setUserResolver(fn()=>$user);
        return $next($request);
    }
}
