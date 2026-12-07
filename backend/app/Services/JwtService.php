<?php
namespace App\Services;
use App\Models\User;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
class JwtService {
    private function key(): string {
        $key = (string) config('ftr.jwt_secret');
        if (strlen($key) < 32) throw new \LogicException('JWT_SECRET must contain at least 32 characters');
        return $key;
    }
    public function issue(User $user): string {
        $now = time();
        return JWT::encode(['iss'=>'c360-ftr','aud'=>'c360-api','sub'=>(string)$user->id,'iat'=>$now,'nbf'=>$now,'exp'=>$now+3600,'role'=>$user->role], $this->key(), 'HS256');
    }
    public function subject(string $token): string {
        $c = JWT::decode($token, new Key($this->key(), 'HS256'));
        if (($c->iss ?? null)!=='c360-ftr' || ($c->aud ?? null)!=='c360-api' || !isset($c->exp,$c->iat,$c->nbf,$c->sub) || !is_string($c->sub) || !ctype_digit($c->sub)) throw new \UnexpectedValueException('Invalid claims');
        return $c->sub;
    }
}
