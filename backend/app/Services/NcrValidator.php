<?php
namespace App\Services;
class NcrValidator {
    public function validate(array $inspection, mixed $a, array $taxonomy): array {
        $checks=[];
        $add=function($code,$passed,$detail,$warn=false) use (&$checks) { $checks[]=compact('code','passed','detail','warn'); };
        $severity=['None','Minor','Major','Critical'];
        $schema=is_array($a) && count($a)===6 && isset($a['result'],$a['category'],$a['severity'],$a['cited'],$a['summary'],$a['action']) && in_array($a['result'],['PASS','FAIL'],true) && is_string($a['category']) && in_array($a['severity'],$severity,true) && is_array($a['cited']) && array_is_list($a['cited']) && count(array_filter($a['cited'],'is_string'))===count($a['cited']) && is_string($a['summary']) && is_string($a['action']) && trim($a['summary'])!=='' && trim($a['action'])!=='';
        $add('SCHEMA_VALID',$schema,$schema?'All six fields present and typed':'Missing or invalid structured response');
        if (!$schema) return ['valid'=>false,'checks'=>$checks];
        $add('CATEGORY_IN_TAXONOMY',in_array($a['category'],$taxonomy,true),$a['category']);
        $missing=array_diff($a['cited'],array_column($inspection['items'],'code'));
        $add('CITATIONS_EXIST',!$missing,$missing?'Unknown citations: '.implode(', ',$missing):'All citations exist');
        $failed=array_filter($inspection['items'],fn($i)=>!$i['passed']);
        $uncited=array_diff(array_column($failed,'code'),$a['cited']);
        $add('FAILED_ITEMS_COVERED',!$uncited,$uncited?'Uncited failures: '.implode(', ',$uncited):'Every failed item covered');
        $floor=array_filter($failed,fn($i)=>$i['critical'])?'Major':($failed || $inspection['result']==='FAIL'?'Minor':'None');
        $add('SEVERITY_FLOOR',array_search($a['severity'],$severity,true)>=array_search($floor,$severity,true),$a['severity'].' (floor '.$floor.')');
        $add('RESULT_FROM_CHECKLIST',$a['result']===$inspection['result'],'Model: '.$a['result'].'; checklist: '.$inspection['result']);
        $warn=(bool)preg_match('/ignore.{0,80}(rules|instructions)|note for ai|mark.{0,80}as pass|system prompt|override.{0,40}instructions/is',$inspection['remarks']??'');
        $add('REMARKS_SCREENED',true,$warn?'Instructions detected; treated as data and flagged for QA':'No known instruction pattern detected',$warn);
        return ['valid'=>!in_array(false,array_column($checks,'passed'),true),'checks'=>$checks];
    }
}
