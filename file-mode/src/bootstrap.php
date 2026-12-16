<?php
declare(strict_types=1);

require dirname(__DIR__,2).'/vendor/autoload.php';
require __DIR__.'/Renderer.php';
require __DIR__.'/Store.php';
require __DIR__.'/GoogleSheets.php';
require __DIR__.'/Languages.php';
require __DIR__.'/Navigation.php';
require __DIR__.'/BuilderAdvanced.php';
require __DIR__.'/MediaLocalization.php';
require __DIR__.'/SiteOptions.php';
require __DIR__.'/OriginalView.php';
require __DIR__.'/FileMedia.php';
require __DIR__.'/SitePackage.php';
require __DIR__.'/SharedChrome.php';
require __DIR__.'/SiteLayout.php';
require __DIR__.'/LayoutSets.php';
require __DIR__.'/Assets.php';
require __DIR__.'/Sections.php';
require __DIR__.'/EmbedPolicy.php';
require __DIR__.'/Consent.php';
require __DIR__.'/Seo.php';
require __DIR__.'/SiteIcon.php';
require_once __DIR__.'/MediaRoutes.php';
require __DIR__.'/SitePublisher.php';
require_once __DIR__.'/ImageDelivery.php';
require __DIR__.'/Hosting.php';
require_once __DIR__.'/StoragePolicy.php';
require __DIR__.'/AccountSecurity.php';
require __DIR__.'/SecureBackup.php';
require __DIR__.'/SecurityStatus.php';
require __DIR__.'/ContentApi.php';
require __DIR__.'/AiApi.php';
require __DIR__.'/Categories.php';
require __DIR__.'/Fields.php';
\CareFile\Hosting::load();

function careFileStore(): \CareFile\Store
{
    return new \CareFile\Store(getenv('CARE_FILE_ROOT') ?: dirname(__DIR__).'/var');
}


require_once __DIR__.'/SessionPolicy.php';

require_once __DIR__.'/Newsletter.php';

require_once __DIR__.'/PublicAudio.php';
require_once __DIR__.'/VisualPilot.php';

require_once __DIR__.'/EditorAccess.php';
require_once __DIR__.'/Access.php';
require_once __DIR__.'/Workspace.php';
require_once __DIR__.'/CareOptions.php';
require_once __DIR__.'/ContentMap.php';

require_once __DIR__.'/PageBuilder.php';
require_once __DIR__.'/InquiryForm.php';

require_once dirname(__DIR__,2).'/plugins/events/Plugin.php';
require_once dirname(__DIR__,2).'/plugins/announcements/Plugin.php';
require_once __DIR__.'/Plugins.php';

require_once __DIR__.'/PublicDemo.php';
