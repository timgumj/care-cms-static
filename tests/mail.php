<?php
declare(strict_types=1);
require __DIR__.'/Support.php';$fixture=fixture();
$mail=$fixture['work'].'/mail.txt';$cookie=$fixture['work'].'/cookies';$port=8097;
$sink=proc_open([PHP_BINARY,__DIR__.'/smtp-sink.php','--output='.$mail,'--port=8125'],[0=>['pipe','r'],1=>['file',$fixture['work'].'/smtp.log','a'],2=>['file',$fixture['work'].'/smtp.log','a']],$sinkPipes);fclose($sinkPipes[0]);
$env=getenv();$env['CARE_ACCOUNT_MAILER_DSN']='smtp://127.0.0.1:8125?auto_tls=false';$env['LOGIN_MAIL_FROM']='noreply@example.invalid';$env['CARE_FRONTEND_ORIGIN']='http://127.0.0.1:'.$port;
$server=proc_open([PHP_BINARY,'-S','127.0.0.1:'.$port,'-t','public','public/index.php'],[0=>['pipe','r'],1=>['file',$fixture['work'].'/server.log','a'],2=>['file',$fixture['work'].'/server.log','a']],$serverPipes,$fixture['root'],$env);fclose($serverPipes[0]);
function requestMailScreen(string $path,?array $input=null): array{
    global $cookie,$port;
    $curl=curl_init('http://127.0.0.1:'.$port.$path);curl_setopt_array($curl,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_HEADER=>true,CURLOPT_COOKIEFILE=>$cookie,CURLOPT_COOKIEJAR=>$cookie,CURLOPT_TIMEOUT=>20]);
    if($input!==null)curl_setopt_array($curl,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query($input)]);
    $response=curl_exec($curl);if($response===false)throw new RuntimeException('Local mail test HTTP request failed.');$status=curl_getinfo($curl,CURLINFO_RESPONSE_CODE);curl_close($curl);return [$status,$response];
}
function mailToken(string $html): string{if(!preg_match('/name="_token"[^>]*value="([^"]+)"/',$html,$m))throw new RuntimeException('Missing token.');return html_entity_decode($m[1]);}
try{
    for($i=0;$i<80;$i++){if(is_file($mail.'.ready')&&@fsockopen('127.0.0.1',$port,$e,$s,.1))break;usleep(100000);}
    [, $login]=requestMailScreen('/manage/login/');[$status]=requestMailScreen('/manage/login/',['_token'=>mailToken($login),'username'=>$fixture['username'],'password'=>$fixture['password']]);expect($status===303,'SMTP test owner signs in');
    [, $accounts]=requestMailScreen('/manage/accounts/');$fields=['_token'=>mailToken($accounts),'displayName'=>'Fictional editor','email'=>'invitee@example.invalid','accessRole'=>'ROLE_EDITOR'];
    [$status,$response]=requestMailScreen('/manage/accounts/',$fields);expect($status===303&&str_contains($response,'status=invited'),'SMTP acceptance is required for invitation-sent status');
    $captured=is_file($mail)?quoted_printable_decode(file_get_contents($mail)):'';
    expect(str_contains($captured,'invitee@example.invalid')&&str_contains($captured,'/manage/invite/'),'invitation reaches a local SMTP sink with the activation link');
    proc_terminate($sink);proc_close($sink);$sink=null;
    $fields['email']='another@example.invalid';[$status,$response]=requestMailScreen('/manage/accounts/',$fields);expect($status===303&&str_contains($response,'status=saved'),'unavailable SMTP does not claim delivery');
    [, $fallback]=requestMailScreen('/manage/accounts/');expect(str_contains($fallback,'Email was unavailable.')&&str_contains($fallback,'Open invitation'),'administrator receives a truthful one-time fallback link');
}finally{proc_terminate($server);proc_close($server);if(is_resource($sink)){proc_terminate($sink);proc_close($sink);}}
