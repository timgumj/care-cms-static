<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
$options=getopt('',['output:','port:','messages:']);$file=$options['output'];$port=(int)$options['port'];
$server=stream_socket_server('tcp://127.0.0.1:'.$port,$error,$message);if(!$server)exit(1);file_put_contents($file.'.ready','ready');
$count = (int)($options['messages'] ?? 1);
for ($message = 0; $message < $count; $message++) {
    $connection=@stream_socket_accept($server,30);if(!$connection)exit(1);stream_set_timeout($connection,20);fwrite($connection,"220 test.invalid ESMTP\r\n");$data=false;$body='';
    while(($line=fgets($connection))!==false){
        if($data){if(rtrim($line,"\r\n")==='.'){$data=false;file_put_contents($file,$body,FILE_APPEND);fwrite($connection,"250 accepted\r\n");}else $body.=$line;continue;}
        $verb=strtoupper(strtok($line," \r\n"));
        if($verb==='EHLO')fwrite($connection,"250-test.invalid\r\n250 PIPELINING\r\n");
        elseif($verb==='DATA'){$data=true;fwrite($connection,"354 end with a dot\r\n");}
        elseif($verb==='QUIT'){fwrite($connection,"221 bye\r\n");break;}
        else fwrite($connection,"250 ok\r\n");
    }
    fclose($connection);
}
fclose($server);
