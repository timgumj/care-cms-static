<?php
declare(strict_types=1);
require __DIR__.'/Support.php';$fixture=fixture();require $fixture['root'].'/file-mode/src/bootstrap.php';
$output=$fixture['work'].'/hosting';$command=[PHP_BINARY,$fixture['root'].'/file-mode/bin/prepare-hosting.php','--origin=https://example.invalid','--output='.$output,'--content='.$fixture['data'],'--theme='.$fixture['root'].'/examples/demo/theme','--admin=owner@example.invalid','--password-stdin','--staging'];
$process=proc_open($command,[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,$fixture['root']);fwrite($pipes[0],bin2hex(random_bytes(20))."\n");fclose($pipes[0]);$out=stream_get_contents($pipes[1]).stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);if(proc_close($process)!==0)throw new RuntimeException($out);
foreach(['app/.htaccess','data/.htaccess','public/.htaccess','public/index.php','app/vendor/autoload.php','app/composer.lock','app/LICENSE','app/resources/editor/text-definitions.json','data/current'] as $path)expect(is_file($output.'/'.$path),'hosting package includes '.$path);
expect(file_get_contents($output.'/app/resources/editor/text-definitions.json')===file_get_contents($fixture['root'].'/resources/editor/text-definitions.json'),'hosting preserves the shared text contract');
expect(!is_file($output.'/public/account.json')&&!is_dir($output.'/public/data'),'private data stays outside public');
$config=require $output.'/app/file-mode/config.php';expect($config['origin']==='https://example.invalid'&&$config['discourageIndexing']===true,'hosting origin and noindex configured');expect(file_get_contents($output.'/data/preview-key')!==file_get_contents($fixture['data'].'/preview-key'),'new hosting install gets a fresh preview key');
$staticZip = $fixture['work'].'/static.zip';
careFileStore()->export($staticZip,$fixture['root'].'/public/assets');
$zip = new ZipArchive();
expect($zip->open($staticZip)===true && str_contains((string)$zip->getFromName('404.html'),'Page not found')
    && str_contains((string)$zip->getFromName('.htaccess'),'ErrorDocument 404 /404.html'),'static export includes the branded 404 and the Apache rule');
$zip->close();
echo "Hosting package checks passed.\n";
