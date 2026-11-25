<?php
namespace App\Integration;

final class GoogleTransport implements ProviderTransport
{
    public function request(string $method,string $url,array $body=[],?string $token=null,bool $form=false): array
    {
        $parts=parse_url($url);
        if(($parts['scheme']??'')!=='https' || !in_array($parts['host']??'',['oauth2.googleapis.com','www.googleapis.com','sheets.googleapis.com'],true) || isset($parts['user']) || isset($parts['pass']) || isset($parts['port']))throw new \InvalidArgumentException('Provider URL refused.');
        if(!extension_loaded('curl'))throw new \RuntimeException('PHP cURL is required for integrations.');
        $handle=curl_init($url);$headers=['Accept: application/json'];
        if($token!==null){if(preg_match('/[\r\n]/',$token))throw new \InvalidArgumentException('Invalid token.');$headers[]='Authorization: Bearer '.$token;}
        $options=[CURLOPT_CUSTOMREQUEST=>$method,CURLOPT_RETURNTRANSFER=>false,CURLOPT_CONNECTTIMEOUT=>4,CURLOPT_TIMEOUT=>12,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS];
        if($body){$headers[]='Content-Type: '.($form?'application/x-www-form-urlencoded':'application/json');$options[CURLOPT_POSTFIELDS]=$form?http_build_query($body):json_encode($body,JSON_THROW_ON_ERROR);}
        $response='';$options[CURLOPT_WRITEFUNCTION]=static function($handle,string $chunk)use(&$response):int{if(strlen($response)+strlen($chunk)>1000000)return 0;$response.=$chunk;return strlen($chunk);};
        $options[CURLOPT_HTTPHEADER]=$headers;curl_setopt_array($handle,$options);
        $ok=curl_exec($handle);$status=(int)curl_getinfo($handle,CURLINFO_RESPONSE_CODE);curl_close($handle);
        if($ok===false)throw new \RuntimeException('Provider network request failed.');
        $json=$response!==''?json_decode($response,true):[];
        return ['status'=>$status,'data'=>is_array($json)?$json:[]];
    }
}
