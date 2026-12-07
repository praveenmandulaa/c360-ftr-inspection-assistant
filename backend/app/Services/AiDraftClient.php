<?php
namespace App\Services;
use Illuminate\Support\Facades\Http;
use App\Models\DefectCategory;
class AiDraftClient {
    public function draft(array $inspection): array {
        return Http::acceptJson()->withHeaders(['X-Internal-Key'=>config('ai.internal_key')])->connectTimeout(3)->timeout(240)->post(config('ai.url').'/internal/draft',[
            'inspection'=>$inspection,
            'template'=>['activity'=>$inspection['activity'],'items'=>array_map(fn($i)=>array_intersect_key($i,array_flip(['code','description','critical'])),$inspection['items'])],
            'taxonomy'=>DefectCategory::orderBy('name')->pluck('name')->all(),
        ])->throw()->json();
    }
}
