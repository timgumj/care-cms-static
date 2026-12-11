<?php
declare(strict_types=1);
function fixture(string $starter='demo'): array {
 putenv('CARE_PAGE_BUILDER=0'); // Core fixtures exercise the explicitly supported legacy fallback.
 $root=dirname(__DIR__);$work=sys_get_temp_dir().'/care-static-'.bin2hex(random_bytes(8));mkdir($work,0700,true);$data=$work.'/data';
 $password=bin2hex(random_bytes(20));$username='test-'.bin2hex(random_bytes(5));
 $command=[PHP_BINARY,$root.'/bin/install.php','--data='.$data,'--origin=http://127.0.0.1:8088','--username='.$username,'--password-stdin','--starter='.$starter,'--plugins=announcements'];
 $process=proc_open($command,[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,$root);
 fwrite($pipes[0],$password."\n");fclose($pipes[0]);$output=stream_get_contents($pipes[1]);$error=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);
 if(proc_close($process)!==0)throw new RuntimeException('Fixture installation failed: '.$error.$output);
 if(str_contains($output,$password))throw new RuntimeException('Installer logged a password.');
 putenv('CARE_FILE_ROOT='.$data);putenv('CARE_THEME_MEDIA_ROOT='.$root.'/examples/'.$starter.'/theme');putenv('CARE_FRONTEND_ORIGIN=http://127.0.0.1:8088');putenv('CARE_STATIC_PUBLISH=1');
 return compact('root','work','data','password','username');
}
function expect(bool $condition,string $message): void {if(!$condition)throw new RuntimeException($message);echo "PASS: $message\n";}
function rejects(callable $call,string $message): void {try{$call();}catch(InvalidArgumentException|RuntimeException|OutOfBoundsException){expect(true,$message);return;}throw new RuntimeException('Expected rejection: '.$message);}
