<?php
namespace App\Service;
final class SiteSettings {
 public const DATE_FORMATS=['d.m.Y','j F Y','F j, Y','Y-m-d'];
 public const TIME_FORMATS=['H:i','g:i a'];
 public function __construct(private PrivateSettings $files, private string $baseUri) {}
 public function validateGeneral(array $input):array{
  foreach($input as $value)if(!is_string($value))throw new \DomainException('Settings fields must contain text.');
  $title=trim($input['title']??'');$tagline=trim($input['tagline']??'');$url=rtrim(trim($input['public_url']??''),'/');$parts=parse_url($url);
  if($title===''||mb_strlen($title)>120||mb_strlen($tagline)>200||!filter_var($url,FILTER_VALIDATE_URL)||!in_array($parts['scheme']??'',['https','http'],true)||($parts['scheme']==='http'&&!in_array($parts['host'],['127.0.0.1','localhost','[::1]'],true))||isset($parts['user'])||isset($parts['pass'])||isset($parts['query'])||isset($parts['fragment'])||!in_array($parts['path']??'',['','/'],true))throw new \DomainException('Enter a title and an HTTPS website origin (HTTP is allowed only for localhost). Subdirectory URL deployments require server configuration.');
  if(!in_array($input['language']??'', array_keys(WebsiteLanguages::CHOICES),true)||!in_array($input['timezone']??'',\DateTimeZone::listIdentifiers(),true)||!in_array($input['date_format']??'',self::DATE_FORMATS,true)||!in_array($input['time_format']??'',self::TIME_FORMATS,true)||!in_array((int)($input['week_start']??-1),[0,1,6],true))throw new \DomainException('Choose valid language, date, time and week settings.');
  $values=array_intersect_key($input,array_flip(['language','timezone','date_format','time_format']));return $values+['title'=>$title,'tagline'=>$tagline,'public_url'=>$url,'week_start'=>(int)$input['week_start']];
 }
}
