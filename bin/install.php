<?php
declare(strict_types=1);
$options=getopt('',['data:','username:','password-stdin','origin:','starter:','plugins:']);
try {
 $root=dirname(__DIR__);$data=$options['data']??$root.'/data';$origin=rtrim($options['origin']??'http://127.0.0.1:8080','/');
 if(!preg_match('~^(?:https://[a-z0-9.-]+(?::[0-9]{2,5})?|http://127\.0\.0\.1:[0-9]{4,5})$~iD',$origin))throw new InvalidArgumentException('Choose an HTTPS origin or a local loopback origin.');
 $username=trim($options['username']??'');if($username===''||strlen($username)>254||str_contains($username,"\0")||!isset($options['password-stdin']))throw new InvalidArgumentException('Supply --username and --password-stdin.');
 $starter=$options['starter']??'blank';if(!in_array($starter,['blank','vita','demo'],true))throw new InvalidArgumentException('Choose blank, vita or demo.');
 $password=rtrim((string)fgets(STDIN),"\r\n");if(strlen($password)<12||strlen($password)>72||str_contains($password,"\0"))throw new InvalidArgumentException('Choose a password between 12 and 72 bytes.');
 if(is_dir($data)&&count(array_diff(scandir($data),['.','..']))>0)throw new RuntimeException('Use an empty data folder. Existing installations are never reset.');
 if(!is_dir($data)&&!mkdir($data,0700,true))throw new RuntimeException('Cannot create private data directory.');$data=realpath($data);
 putenv('CARE_FILE_ROOT='.$data);putenv('CARE_THEME_MEDIA_ROOT='.$root.'/examples/'.($starter==='demo'?'demo':'vita').'/theme');putenv('CARE_FRONTEND_ORIGIN='.$origin);putenv('CARE_STATIC_PUBLISH=1');
 require $root.'/file-mode/src/bootstrap.php';
 if($starter==='vita'||$starter==='blank'){
  $store=careFileStore();$seed=require $root.'/examples/'.$starter.'/site.php';$selection=(string)($options['plugins']??'none');$seed=\CareFile\Plugins::configure($seed,$selection==='none'?[]:array_values(array_filter(explode(',',$selection))));$store->initialize($seed);
  $store->writeAccount($username,(new Symfony\Component\PasswordHasher\Hasher\NativePasswordHasher())->hash($password));
  (new Symfony\Component\Filesystem\Filesystem())->copy($root.'/file-mode/private.htaccess',$data.'/.htaccess');
  file_put_contents($data.'/preview-key',bin2hex(random_bytes(32)));chmod($data.'/preview-key',0600);
  echo $starter==='vita'?"Installed the bilingual VITA starter in new private storage. Your password was not logged.\n":"Installed a clean website in new private storage. Switch on the VITA starter pack from the dashboard at any time. Your password was not logged.\n";exit;
 }
 $package=require $root.'/examples/demo/site.php';
 $fs=new Symfony\Component\Filesystem\Filesystem();$fs->dumpFile($data.'/site-package.json',json_encode($package,JSON_THROW_ON_ERROR));$fs->copy($root.'/file-mode/private.htaccess',$data.'/.htaccess');$fs->dumpFile($data.'/preview-key',bin2hex(random_bytes(32)));@chmod($data.'/preview-key',0600);
 $pages=[];foreach($package['templates'] as $template){if($template['creationOnly']??false)continue;$id=$template['id'];$pages[$id]=['id'=>$id,'path'=>$template['path'],'title'=>$template['title'],'seoTitle'=>$template['title'],'description'=>$template['description'],'kind'=>$template['kind'],'locale'=>'en-AT','content'=>'','footer'=>'','translationKey'=>null,'wasPublished'=>true,'version'=>1,'updatedAt'=>gmdate('c'),'publishedAt'=>gmdate('c'),'template'=>$id,'themeFields'=>array_map(static fn($f)=>$f['value'],$template['fields'])];}
 $store=careFileStore();$store->initialize(['favicon'=>'/theme/images/example.svg','name'=>'Care CMS Demo','site_title'=>'Care CMS Demo','origin'=>$origin,'bookingUrl'=>'','aliases'=>[],'pages'=>$pages,'discourage_indexing'=>true,'packageVersion'=>'care-demo:0.1.0:1','themeSharedVersion'=>1]);
 $store->writeAccount($username,(new Symfony\Component\PasswordHasher\Hasher\NativePasswordHasher())->hash($password));
 echo "Installed fictional demo content in a new private data folder. Your password was not logged.\n";
}catch(Throwable $error){fwrite(STDERR,$error->getMessage()."\n");exit(1);}
