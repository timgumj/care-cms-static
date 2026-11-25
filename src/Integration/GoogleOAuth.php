<?php
namespace App\Integration;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Lock\LockFactory;

final class GoogleOAuth
{
    public function __construct(private ProviderTransport $http,private GoogleConnectionStore $vault,private ConnectorRegistry $registry,
        #[Autowire('%env(GOOGLE_CLIENT_ID)%')] private string $clientId,
        #[Autowire('%env(GOOGLE_CLIENT_SECRET)%')] private string $clientSecret,
        #[Autowire('%env(DEFAULT_URI)%')] private string $baseUri,
        #[Autowire(service:'app.security_lock_factory')] private LockFactory $locks) {}

    public function configured(): bool { return $this->clientId!==''&&$this->clientSecret!==''&&$this->vault->ready()&&extension_loaded('curl'); }
    public function redirectUri(): string
    {
        $parts=parse_url($this->baseUri);
        if(!$parts || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment']) || !in_array($parts['path']??'',['','/'],true) || !(($parts['scheme']??'')==='https'||(($parts['scheme']??'')==='http'&&in_array($parts['host']??'',['127.0.0.1','localhost'],true))))throw new \RuntimeException('Use an HTTPS site origin for Google OAuth.');
        return rtrim($this->baseUri,'/').'/manage/integrations/google/callback';
    }
    public function authorization(string $connector,string $state,string $verifier): string
    {
        if(!$this->configured())throw new \RuntimeException('Configure Google OAuth and the encryption key first.');
        return 'https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query([
            'client_id'=>$this->clientId,'redirect_uri'=>$this->redirectUri(),'response_type'=>'code','scope'=>$this->registry->get($connector)['scope'],
            'access_type'=>'offline','prompt'=>'consent','state'=>$state,'code_challenge'=>rtrim(strtr(base64_encode(hash('sha256',$verifier,true)),'+/','-_'),'='),'code_challenge_method'=>'S256',
        ]);
    }
    public function exchange(string $connector,string $code,string $verifier): void
    {
        $definition=$this->registry->get($connector);
        $response=$this->http->request('POST','https://oauth2.googleapis.com/token',['client_id'=>$this->clientId,'client_secret'=>$this->clientSecret,'code'=>$code,'code_verifier'=>$verifier,'grant_type'=>'authorization_code','redirect_uri'=>$this->redirectUri()],null,true);
        $data=$response['data'];
        if($response['status']!==200 || !is_string($data['access_token']??null) || !is_string($data['refresh_token']??null) || !in_array($definition['scope'],explode(' ',$data['scope']??''),true))throw new \RuntimeException('Google did not grant the required offline access. Reconnect and approve the requested permission.');
        $this->vault->put($connector,['access_token'=>$data['access_token'],'refresh_token'=>$data['refresh_token'],'expires_at'=>time()+max(60,min(86400,(int)($data['expires_in']??3600))),'scope'=>$definition['scope']]);
    }
    public function accessToken(string $connector): string
    {
        $this->registry->get($connector);
        $lock=$this->locks->createLock('integration-token-'.$connector);$lock->acquire(true);
        try {
            $data=$this->vault->get($connector);
            if(!$data)throw new \RuntimeException('Reconnect the Google account.');
            if(($data['expires_at']??0)>time()+60)return $data['access_token'];
            $response=$this->http->request('POST','https://oauth2.googleapis.com/token',['client_id'=>$this->clientId,'client_secret'=>$this->clientSecret,'refresh_token'=>$data['refresh_token'],'grant_type'=>'refresh_token'],null,true);
            if($response['status']!==200 || !is_string($response['data']['access_token']??null))throw new \RuntimeException('Google access expired. Reconnect the account.');
            $data['access_token']=$response['data']['access_token'];$data['expires_at']=time()+max(60,min(86400,(int)($response['data']['expires_in']??3600)));$this->vault->put($connector,$data);
            return $data['access_token'];
        }finally{$lock->release();}
    }
}
