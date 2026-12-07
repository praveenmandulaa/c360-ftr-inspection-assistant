<?php
namespace App\Services;
/** Writes bounded-size page streams directly to disk; only object offsets remain in memory. */
class StreamingReportPdf {
    private $file; private array $offsets=[]; private array $pages=[]; private int $next=4;
    public function __construct(string $path) { $this->file=fopen($path,'wb'); fwrite($this->file,"%PDF-1.4\n"); $this->obj(1,'<< /Type /Catalog /Pages 2 0 R >>'); $this->obj(3,'<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>'); }
    private function obj(int $id,string $body): void { $this->offsets[$id]=ftell($this->file); fwrite($this->file,"$id 0 obj\n$body\nendobj\n"); }
    public function page(array $lines): void { $page=$this->next++; $content=$this->next++; $this->pages[]="$page 0 R"; $s="BT /F1 10 Tf 40 800 Td 15 TL\n"; foreach($lines as $line){ $line=iconv('UTF-8','Windows-1252//TRANSLIT//IGNORE',$line) ?: ''; $line=str_replace(['\\','(',')',"\r","\n"],['\\\\','\\(','\\)',' ',' '],$line); $s.="($line) Tj T*\n"; } $s.='ET'; $this->obj($page,"<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R >> >> /Contents $content 0 R >>"); $this->obj($content,'<< /Length '.strlen($s)." >>\nstream\n$s\nendstream"); }
    public function finish(): void { $this->obj(2,'<< /Type /Pages /Count '.count($this->pages).' /Kids ['.implode(' ',$this->pages).'] >>'); $pos=ftell($this->file); fwrite($this->file,"xref\n0 {$this->next}\n0000000000 65535 f \n"); for($i=1;$i<$this->next;$i++) fwrite($this->file,sprintf("%010d 00000 n \n",$this->offsets[$i])); fwrite($this->file,"trailer\n<< /Size {$this->next} /Root 1 0 R >>\nstartxref\n$pos\n%%EOF\n"); fclose($this->file); }
}
