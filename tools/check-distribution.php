<?php
declare(strict_types=1);
$root=dirname(__DIR__);$count=0;
$skip=['vendor','node_modules','.git','.svelte-kit','build','data','var','dist','test-results','playwright-report'];
$walk=function(string $dir)use(&$walk,&$count,$root,$skip):void{foreach(new FilesystemIterator($dir,FilesystemIterator::SKIP_DOTS) as $file){if($file->isLink())throw new RuntimeException('Symlink in distribution');if($file->isDir()){if(!in_array($file->getFilename(),array_diff($skip,['vendor']),true)&&!($file->getFilename()==='vendor'&&$dir===$root))$walk($file->getPathname());continue;}$relative=str_replace('\\','/',substr($file->getPathname(),strlen($root)+1));
 if(preg_match('~(?:^|/)(?:account\.json|team\.json|profiles\.json|security\.json|preview-key|security-key|config\.php|\.env|.*\.(?:db|sqlite|zip|log|pem|key))$~iD',$relative))throw new RuntimeException('Private/runtime file in source: '.$relative);
 if(preg_match('/\.(?:php|js|json|yml|yaml|md|html|css|svelte)$/',$relative)){$content=file_get_contents($file->getPathname());if(preg_match('~wombandheart\.ch|care-staging\.zorawebdesign\.com|timgu[\\\\/]+(?:Documents|AppData)|-----BEGIN (?:RSA |OPENSSH )?PRIVATE KEY-----|gh[pousr]_[A-Za-z0-9]{30,}|\$2[aby]\$[0-9]{2}\$[./A-Za-z0-9]{53}~',$content))throw new RuntimeException('Client data or credential pattern in '.$relative);}
 $count++;}};$walk($root);
$composer=json_decode(file_get_contents($root.'/composer.json'),true);foreach(array_keys($composer['require']) as $name)if(str_starts_with($name,'doctrine/')||in_array($name,['ext-pdo','ext-pdo_sqlite','ext-mysqli'],true))throw new RuntimeException('Database dependency in static edition');
echo "Distribution reviewed: $count source files; no installation data or database requirements.\n";
