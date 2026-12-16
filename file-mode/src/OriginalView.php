<?php
declare(strict_types=1);

namespace CareFile;

use Twig\{Environment,TwigFilter,TwigFunction};
use Twig\Loader\FilesystemLoader;

final class OriginalView
{
    public static function render(string $template,string $locale,string $token,array $paths,array $context=[]): string
    {
        $twig = new Environment(new FilesystemLoader(dirname(__DIR__,2).'/templates'),['autoescape'=>'html']);
        $translations = $locale==='de' ? \Symfony\Component\Yaml\Yaml::parse((string)file_get_contents(dirname(__DIR__,2).'/translations/messages.de.yaml')) : [];
        $translations['The user chooses their own password through an email link. Login verification codes go to their own email address.'] = $locale==='de'
            ? 'Die eingeladene Person legt ihr Passwort über einen einmaligen Einladungslink fest.' : 'The user chooses their password through a one-time invitation link.';
        $twig->addFilter(new TwigFilter('trans',static fn(string $key):string=>\App\Service\AdminTranslations::text($locale==='de'?$key:($translations[$key]??$key),$translations[$key]??'',$locale)));
        $twig->addFunction(new TwigFunction('csrf_token',static fn(string $purpose):string=>$token));
        $twig->addFunction(new TwigFunction('is_granted',static fn(string $role):bool=>$role==='ROLE_ADMIN' && ($_SESSION['userRole']??'')==='admin'));
        $twig->addFunction(new TwigFunction('path',static function(string $name,array $parameters=[])use($paths):string {
            $path = $paths[$name]??throw new \LogicException('Unmapped view route '.$name);
            foreach ($parameters as $key=>$value) $path = str_replace('{'.$key.'}',rawurlencode((string)$value),$path);
            return $path;
        }));
        $context['app'] = ['request'=>['locale'=>$locale],'flashes'=>[],'user'=>['id'=>$_SESSION['accountId']??'']];
        return $twig->load('admin/'.$template.'.html.twig')->renderBlock('content',$context);
    }
}
