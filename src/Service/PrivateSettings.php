<?php
namespace App\Service;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
final class PrivateSettings
{
 public function __construct(#[Autowire('%kernel.project_dir%')] private string $root){}
 private function file(string $name):string{if(!in_array($name,['site-settings','site-layouts','certifications','user-avatars','user-locales','installed-release'],true))throw new \InvalidArgumentException('Invalid settings document.');return $this->root.'/var/security/'.$name.'.json';}
 public function read(string $name):array{$file=$this->file($name);if(!is_file($file))return [];if(is_link($file)||filesize($file)>5*1024*1024)throw new \RuntimeException('Unsafe settings file.');$data=json_decode(file_get_contents($file),true,32,JSON_THROW_ON_ERROR);if(!is_array($data))throw new \RuntimeException('Invalid settings file.');return $data;}
 public function change(string $name,callable $change):array{
  $file=$this->file($name);$directory=dirname($file);if(!is_dir($directory))mkdir($directory,0700,true);if(is_link($directory)||is_link($file))throw new \RuntimeException('Linked settings files are forbidden.');
  $lock=fopen($directory.'/'.$name.'.lock','c');if(!$lock||!flock($lock,LOCK_EX))throw new \RuntimeException('Could not lock settings.');
  try{$data=$change($this->read($name));$encoded=json_encode($data,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);if(strlen($encoded)>5*1024*1024)throw new \LengthException('Settings size limit exceeded.');(new Filesystem())->dumpFile($file,$encoded);chmod($file,0600);return $data;}finally{flock($lock,LOCK_UN);fclose($lock);}
 }
}
