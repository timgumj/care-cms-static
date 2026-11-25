<?php
declare(strict_types=1);
namespace CareFile;

/** Authenticator secrets are encrypted separately from password hashes; recovery codes are single-use. */
final class AccountSecurity
{
    public function __construct(private Store $store) {}
    private function state(): array
    {
        $file=$this->store->root.'/security.json';if(!file_exists($file))return ['users'=>[]];
        if(is_link($file))throw new \RuntimeException('Account security storage is unavailable.');
        $json=@file_get_contents($file);if($json===false)throw new \RuntimeException('Account security storage is unavailable.');
        return json_decode($json,true,32,JSON_THROW_ON_ERROR);
    }
    public function enabled(string $id): bool {return isset($this->state()['users'][$id]['secret']);}
    public function epoch(string $id): int {return (int)($this->state()['users'][$id]['epoch']??0);}
    public function recoveryCount(string $id): int {return count($this->state()['users'][$id]['recovery']??[]);}
    private static function clock(): \Psr\Clock\ClockInterface
    {
        return new class implements \Psr\Clock\ClockInterface {public function now(): \DateTimeImmutable{return new \DateTimeImmutable('now',new \DateTimeZone('UTC'));}};
    }
    public static function newSecret(): string {return \OTPHP\TOTP::generate(self::clock())->getSecret();}
    public static function provisioningUri(string $secret,string $label): string
    {
        $otp=\OTPHP\TOTP::createFromSecret($secret,self::clock());$otp->setIssuer('Care CMS');$otp->setLabel($label);return $otp->getProvisioningUri();
    }
    private function locked(callable $operation): mixed
    {
        $lock=fopen($this->store->root.'/security.lock','c');if(!$lock||!flock($lock,LOCK_EX))throw new \RuntimeException('Account security is busy. Try again.');
        try{return $operation();}finally{fclose($lock);}
    }
    private function save(array $state): void
    {
        (new \Symfony\Component\Filesystem\Filesystem())->dumpFile($this->store->root.'/security.json',json_encode($state,JSON_THROW_ON_ERROR));@chmod($this->store->root.'/security.json',0600);
    }
    private function key(): string
    {
        $file=$this->store->root.'/security-key';if(is_link($file))throw new \RuntimeException('The account security key is invalid.');
        if(!is_file($file)){
            foreach($this->state()['users']??[] as $user)if(isset($user['secret']))throw new \RuntimeException('The account security key is missing. Restore it from your secure backup.');
            (new \Symfony\Component\Filesystem\Filesystem())->dumpFile($file,bin2hex(random_bytes(32)));@chmod($file,0600);
        }
        $hex=trim((string)file_get_contents($file));if(!preg_match('/^[a-f0-9]{64}$/D',$hex))throw new \RuntimeException('The account security key is invalid.');return hex2bin($hex);
    }
    private function encrypt(string $id,string $secret): string
    {
        $nonce=random_bytes(12);$tag='';$cipher=openssl_encrypt($secret,'aes-256-gcm',$this->key(),OPENSSL_RAW_DATA,$nonce,$tag,$id,16);
        if($cipher===false)throw new \RuntimeException('Could not protect the authenticator key.');return base64_encode($nonce.$tag.$cipher);
    }
    private function decrypt(string $id,string $payload): string
    {
        $data=base64_decode($payload,true);if($data===false||strlen($data)<29)throw new \RuntimeException('The authenticator configuration is invalid.');
        $secret=openssl_decrypt(substr($data,28),'aes-256-gcm',$this->key(),OPENSSL_RAW_DATA,substr($data,0,12),substr($data,12,16),$id);
        if($secret===false)throw new \RuntimeException('The authenticator configuration could not be read.');return $secret;
    }
    private static function matchingStep(string $secret,string $code,int $last=-1): ?int
    {
        if(!preg_match('/^[0-9]{6}$/D',$code))return null;
        $otp=\OTPHP\TOTP::createFromSecret($secret,self::clock());$step=intdiv(time(),30);
        foreach([$step,$step-1,$step+1] as $candidate)if($candidate>$last&&hash_equals($otp->at($candidate*30),$code))return $candidate;
        return null;
    }
    private static function recoveryCodes(): array {return array_map(static fn()=>strtoupper(implode('-',str_split(bin2hex(random_bytes(10)),5))),range(1,10));}
    private static function recoveryHash(string $code): string {return hash('sha256',preg_replace('/[\s-]+/','',strtoupper($code)));}
    public function enable(string $id,string $secret,string $code): array
    {
        return $this->locked(function()use($id,$secret,$code){
            $state=$this->state();if(isset($state['users'][$id]['secret']))throw new \InvalidArgumentException('Two-factor sign-in is already enabled.');
            $step=self::matchingStep($secret,$code);if($step===null)throw new \InvalidArgumentException('The authenticator code is incorrect. Try a new code.');
            $codes=self::recoveryCodes();$state['users'][$id]=['epoch'=>(int)($state['users'][$id]['epoch']??0)+1,'secret'=>$this->encrypt($id,$secret),'lastStep'=>$step,'recovery'=>array_map(self::recoveryHash(...),$codes)];$this->save($state);return $codes;
        });
    }
    public function verify(string $id,string $code): bool
    {
        return $this->locked(function()use($id,$code){
            $state=$this->state();$user=$state['users'][$id]??[];if(!isset($user['secret']))return false;
            if(preg_match('/^[0-9]{6}$/D',$code)){
                $step=self::matchingStep($this->decrypt($id,$user['secret']),$code,(int)($user['lastStep']??-1));if($step===null)return false;$user['lastStep']=$step;
            }else{
                if(!preg_match('/^[a-fA-F0-9\s-]{20,32}$/D',$code))return false;
                $index=null;foreach($user['recovery']??[] as $i=>$hash)if(hash_equals($hash,self::recoveryHash($code)))$index=$i;if($index===null)return false;unset($user['recovery'][$index]);$user['recovery']=array_values($user['recovery']);
            }
            $state['users'][$id]=$user;$this->save($state);return true;
        });
    }
    public function disable(string $id): void
    {
        $this->locked(function()use($id){$state=$this->state();$state['users'][$id]=['epoch'=>(int)($state['users'][$id]['epoch']??0)+1];$this->save($state);});
    }
    public function rotateRecovery(string $id): array
    {
        return $this->locked(function()use($id){$state=$this->state();if(!isset($state['users'][$id]['secret']))throw new \InvalidArgumentException('Enable two-factor sign-in first.');$codes=self::recoveryCodes();$state['users'][$id]['recovery']=array_map(self::recoveryHash(...),$codes);$state['users'][$id]['epoch']++;$this->save($state);return $codes;});
    }
}
