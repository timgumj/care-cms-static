<?php

declare(strict_types=1);

// Render the original VITA presentation without importing its former database service.

$root=dirname(__DIR__,2);

$twig=new Twig\Environment(new Twig\Loader\FilesystemLoader([__DIR__.'/templates',$root.'/templates']),['autoescape'=>'html','strict_variables'=>false]);

$pages=[];$footers=[];$now=gmdate('c');

$labels=['home'=>['Startseite','Home'],'about'=>['Über die Praxis','About the practice'],'services'=>['Leistungen','Services'],'service'=>['Persönliche Beratung','Personal consultation'],'contact'=>['Kontakt & Öffnungszeiten','Contact & hours'],'planner'=>['Kalender & Termine','Calendar & appointments'],'privacy'=>['Datenschutzerklärung','Privacy policy'],'terms'=>['Nutzungsbedingungen','Terms & conditions'],'cookies'=>['Cookie-Richtlinie','Cookie policy']];

foreach(['de','en'] as $lang){

    $en=$lang==='en';$prefix=$en?'/en/':'/';$urls=[];

    foreach(array_keys($labels) as $section)$urls[$section]=$prefix.($section==='home'?'':$section.'/');

    $urls['appointments']=$urls['planner'];$urls['blog']=$prefix.'blog/';

    $context=['english'=>$en,'brand'=>'VITA','urls'=>$urls,'base'=>'/','key'=>'vita'];

    $footers[$lang]=$twig->render('vita/footer.html.twig',array_replace($context,['brand'=>'[care:site-name]']));

    foreach($labels as $section=>$names){

        $id='vita-'.$lang.'-'.$section;$kind=$section==='planner'?'booking':'page';

        $content=$kind==='booking'?'':$twig->render('vita/starter.html.twig',$context+['section'=>$section]);

        $pages[$id]=['id'=>$id,'path'=>$urls[$section],'title'=>$names[$en?1:0],'seoTitle'=>'','description'=>$en?'A fictional practice website. Replace these examples with your own information.':'Fiktive Praxiswebsite. Ersetzen Sie die Beispiele durch Ihre eigenen Informationen.','kind'=>$kind,'locale'=>$lang.'-AT','content'=>$content,'footer'=>$footers[$lang],'translationKey'=>'vita-'.$section,'wasPublished'=>true,'version'=>1,'updatedAt'=>$now,'publishedAt'=>$now];
        if ($section === 'contact') $pages[$id]['contactForm'] = true;

    }

    foreach(['signup','received','confirmed'] as $role){

        $id='vita-'.$lang.'-newsletter-'.$role;$path=$prefix.'newsletter/'.($role==='signup'?'':$role.'/');

        $title=match($role){'signup'=>$en?'Stay in touch':'In Verbindung bleiben','received'=>$en?'Check your email':'Bitte prüfe dein E-Mail-Postfach',default=>$en?'Your registration is confirmed':'Deine Anmeldung ist bestätigt'};

        $text=match($role){'signup'=>$en?'Sign up to receive our news and requested content.':'Melde dich für Neuigkeiten und angeforderte Inhalte an.','received'=>$en?'Open the confirmation email and click its link to complete your registration.':'Öffne die Bestätigungs-E-Mail und klicke auf den Link, um deine Anmeldung abzuschließen.',default=>$en?'Thank you. Your requested content will arrive by email shortly. Check your spam folder if it does not arrive.':'Vielen Dank. Deine angeforderten Inhalte kommen in Kürze per E-Mail. Prüfe bei Bedarf deinen Spam-Ordner.'};

        $body='<main id="main" class="file-article vh-wrap"><h1>'.$title.'</h1><p>'.$text.'</p>'.($role==='signup'?'<div class="care-newsletter-form"><p>'.($en?'Signup will be available soon.':'Die Anmeldung wird bald verfügbar sein.').'</p></div>':'').'</main>';

        $pages[$id]=['id'=>$id,'path'=>$path,'title'=>$title,'seoTitle'=>'','description'=>$text,'kind'=>'page','locale'=>$lang.'-AT','content'=>$body,'footer'=>$footers[$lang],'translationKey'=>'vita-newsletter-'.$role,'seoIndexable'=>false,'wasPublished'=>true,'version'=>1,'updatedAt'=>$now,'publishedAt'=>$now];

    }

    foreach(['archive','article'] as $kind){

        $id='vita-'.$lang.'-'.$kind;

        $pages[$id]=['id'=>$id,'path'=>$prefix.'blog/'.($kind==='article'?'welcome/':''),'title'=>$kind==='archive'?'Blog':($en?'Welcome to our practice':'Willkommen in unserer Praxis'),'seoTitle'=>'','description'=>$en?'News and useful information from our fictional practice.':'Neuigkeiten und hilfreiche Informationen aus unserer fiktiven Praxis.','kind'=>$kind,'locale'=>$lang.'-AT','content'=>$kind==='article'?'<p>'.($en?'This is an example article. Edit it or create your own.':'Dies ist ein Beispielartikel. Bearbeiten Sie ihn oder erstellen Sie einen eigenen.').'</p>':'','footer'=>$footers[$lang],'translationKey'=>'vita-'.$kind,'wasPublished'=>true,'version'=>1,'updatedAt'=>$now,'publishedAt'=>$now];

    }

}

return ['name'=>'VITA','site_title'=>'VITA','siteTemplate'=>'vita','starter'=>'vita','language'=>'de-AT','contentLanguages'=>['de-AT','en-AT'],'tagline'=>'','origin'=>$origin,'bookingUrl'=>'','aliases'=>[],'pages'=>$pages,'sharedFooters'=>$footers,'discourage_indexing'=>true,'favicon'=>'/assets/care-icon.svg'];

