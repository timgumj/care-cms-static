<?php

declare(strict_types=1);

// A clean installation: one editable home page and nothing else.

$now = gmdate('c');
$home = '<main id="main" class="file-article vh-wrap"><h1>Welcome</h1><p>Your website is ready. Edit this page in the dashboard, or switch on the VITA starter pack to see a complete example site.</p></main>';

return ['name'=>'My website','site_title'=>'My website','language'=>'en-AT','tagline'=>'','origin'=>$origin,'bookingUrl'=>'','aliases'=>[],'starter'=>'blank','discourage_indexing'=>true,'favicon'=>'/assets/care-icon.svg',
    'pages'=>['home'=>['id'=>'home','path'=>'/','title'=>'Home','seoTitle'=>'','description'=>'','kind'=>'page','locale'=>'en-AT','content'=>$home,'footer'=>'','translationKey'=>null,'blankStarter'=>true,'contactForm'=>true,'wasPublished'=>true,'version'=>1,'updatedAt'=>$now,'publishedAt'=>$now]]];
