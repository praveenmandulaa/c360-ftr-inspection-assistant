<?php
namespace App\Services;
use Illuminate\Support\Facades\Http;
class ReportBlob {
    public function sas(string $path,string $permissions,bool $container=false): string {
        $account=config('reports.account'); $bucket=config('reports.container'); $version='2021-12-02';
        $start=gmdate('Y-m-d\TH:i:s\Z',time()-300); $expiry=gmdate('Y-m-d\TH:i:s\Z',time()+900);
        $resource=$container?'c':'b'; $canonical='/blob/'.$account.'/'.$bucket.($container?'':'/'.$path);
        $sign=implode("\n",[$permissions,$start,$expiry,$canonical,'','','http,https',$version,$resource,'','','','','','','']);
        $key=base64_decode((string)config('reports.key'),true); if (!$key) throw new \RuntimeException('Blob key missing');
        return http_build_query(['sp'=>$permissions,'st'=>$start,'se'=>$expiry,'spr'=>'http,https','sv'=>$version,'sr'=>$resource,'sig'=>base64_encode(hash_hmac('sha256',$sign,$key,true))],'','&',PHP_QUERY_RFC3986);
    }
    private function url(string $path='',bool $public=false): string { return rtrim(config($public?'reports.public_endpoint':'reports.endpoint'),'/').'/'.config('reports.container').($path?'/'.rawurlencode($path):''); }
private function containerCreationSas(): string
{
    $account = config('reports.account');
    $version = '2021-12-02';

    $start = gmdate('Y-m-d\TH:i:s\Z', time() - 300);
    $expiry = gmdate('Y-m-d\TH:i:s\Z', time() + 900);

    $permissions = 'c';
    $services = 'b';
    $resourceTypes = 'c';
    $protocol = 'http,https';

    $key = base64_decode(
        (string) config('reports.key'),
        true
    );

    if (!$key) {
        throw new \RuntimeException('Blob key missing');
    }

    $stringToSign = implode("\n", [
        $account,
        $permissions,
        $services,
        $resourceTypes,
        $start,
        $expiry,
        '',
        $protocol,
        $version,
        '',
        '',
    ]);

    $signature = base64_encode(
        hash_hmac('sha256', $stringToSign, $key, true)
    );

    return http_build_query([
        'sp' => $permissions,
        'ss' => $services,
        'srt' => $resourceTypes,
        'st' => $start,
        'se' => $expiry,
        'spr' => $protocol,
        'sv' => $version,
        'sig' => $signature,
    ], '', '&', PHP_QUERY_RFC3986);
}
    public function upload(string $path,string $file): void {$r = Http::timeout(30)->put(
    $this->url()
    . '?restype=container&'
    . $this->containerCreationSas()
);

if (!$r->successful() && $r->status() !== 409) {
    $r->throw();
}
        $stream=fopen($file,'rb'); try { Http::timeout(120)->withHeaders(['x-ms-blob-type'=>'BlockBlob','Content-Length'=>(string)filesize($file)])->withBody($stream,'application/pdf')->put($this->url($path).'?'.$this->sas($path,'cw'))->throw(); } finally { fclose($stream); }
    }
    public function download(string $path): string { return $this->url($path,true).'?'.$this->sas($path,'r'); }
}
