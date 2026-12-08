<?php
declare(strict_types=1);
namespace CareFile;

/** Private file-based limits, independent of content publication and other users' sessions. */
final class SessionPolicy
{
    public function __construct(private string $root) {}
    public function read(): array
    {
        $file=$this->root.'/session-settings.json';
        if(!is_file($file))return ['idle_minutes'=>30,'maximum_hours'=>8,'revision'=>1];
        if(is_link($file)||filesize($file)>4096)throw new \RuntimeException('Unsafe session settings.');
        $data=json_decode((string)file_get_contents($file),true,8,JSON_THROW_ON_ERROR);
        self::validate($data);$data['revision']??=1;
        if(!is_int($data['revision'])||$data['revision']<1)throw new \RuntimeException('Invalid session settings revision.');
        return $data;
    }
    public static function validate(array $values): void
    {
        if(!is_int($values['idle_minutes']??null)||$values['idle_minutes']<5||$values['idle_minutes']>120
            ||!is_int($values['maximum_hours']??null)||$values['maximum_hours']<1||$values['maximum_hours']>24
            ||$values['idle_minutes']>$values['maximum_hours']*60)throw new \InvalidArgumentException('Choose 5–120 idle minutes and 1–24 maximum hours.');
    }
    public function save(array $values,int $revision): void
    {
        self::validate($values);
        $lock=fopen($this->root.'/session-settings.lock','c');
        if(!$lock)throw new \RuntimeException('Session settings are unavailable.');
        try{
            if(!flock($lock,LOCK_EX))throw new \RuntimeException('Cannot lock session settings.');
            if($this->read()['revision']!==$revision)throw new Conflict('Session settings changed. Reload this screen.');
            (new \Symfony\Component\Filesystem\Filesystem())->dumpFile($this->root.'/session-settings.json',json_encode(['idle_minutes'=>$values['idle_minutes'],'maximum_hours'=>$values['maximum_hours'],'revision'=>$revision+1],JSON_THROW_ON_ERROR));
            chmod($this->root.'/session-settings.json',0600);
        }finally{fclose($lock);}
    }
    public function active(array $session,?int $now=null): bool
    {
        $now??=time();$values=$this->read();$start=$session['signedIn']??0;$last=$session['lastActivity']??$start;
        return is_int($start)&&is_int($last)&&$start>0&&$last>0&&$now>=$start&&$now>=$last
            &&$now-$start<$values['maximum_hours']*3600&&$now-$last<$values['idle_minutes']*60;
    }
}
