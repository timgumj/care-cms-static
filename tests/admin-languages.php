<?php
declare(strict_types=1);
require dirname(__DIR__).'/file-mode/src/bootstrap.php';
require __DIR__.'/Support.php';
use App\Service\AdminTranslations as I18n;
expect(count(I18n::LANGUAGES)===6,'Six explicitly supported dashboard languages');
foreach (I18n::LANGUAGES as $locale=>$name) {
    expect(I18n::supported($locale) && count(I18n::catalog($locale))>=200,$locale.' has a local catalog');
    expect(I18n::text('Settings','',$locale)!=='',$locale.' resolves common interface labels');
    expect(I18n::text('A missing message','',$locale)==='A missing message',$locale.' uses an honest English fallback');
}
expect(I18n::text('Sign in','Anmelden','de')==='Anmelden','Existing contextual German labels are preserved');
expect(I18n::normalize('../../private')==='en' && !I18n::supported(['ar']),'Untrusted language input cannot select a file');
expect(I18n::direction('ar')==='rtl' && I18n::direction('de')==='ltr','Only Arabic selects RTL dashboard chrome');
expect(I18n::text('Seiten','','es')==='Páginas','Legacy German source labels resolve to the selected language');
expect(I18n::text('Seiten','','en')==='Pages','Legacy source labels resolve to English too');
$root=sys_get_temp_dir().'/care-locale-'.bin2hex(random_bytes(6));
$store=new CareFile\Store($root);
try {
    $store->setProfileLanguage('owner','ar');
    expect($store->profile('owner')['language']==='ar','Profile language persists');
    $store->setProfileLanguage('owner','');
    expect(!isset($store->profile('owner')['language']),'Clearing profile language inherits the site default');
    rejects(fn()=>$store->setProfileLanguage('owner','../../en'),'Invalid profile locale is rejected');
    $live=['name'=>'Test','origin'=>'https://example.invalid','language'=>'de-AT','timezone'=>'Europe/Vienna','date_format'=>'d.m.Y','time_format'=>'H:i'];
    $input=['title'=>'Test','tagline'=>'','public_url'=>'https://example.invalid','favicon'=>'','language'=>'de-AT','timezone'=>'Europe/Vienna','date_format'=>'d.m.Y','time_format'=>'H:i','admin_language'=>'ar'];
    $values=CareFile\SiteOptions::readInput('general',$input,$live,[]);
    expect($values['language']==='de-AT' && $values['admin_language']==='ar','Content and dashboard language are separate settings');
    $input['admin_language']='not-supported';
    rejects(fn()=>CareFile\SiteOptions::readInput('general',$input,$live,[]),'Invalid administration default is rejected');
} finally {(new Symfony\Component\Filesystem\Filesystem())->remove($root);}
