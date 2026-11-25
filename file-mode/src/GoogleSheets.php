<?php
declare(strict_types=1);

namespace CareFile;

use App\Integration\{ConnectorRegistry,GoogleConnectionStore,GoogleOAuth,GoogleTransport};
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Lock\{LockFactory,Store\FlockStore};

final class GoogleSheets implements GoogleConnectionStore
{
    private const CONNECTOR = 'google-sheets';
    private const RANGE = 'CareCMS!A1:D1000';
    private string $file;
    private string $key;
    private GoogleTransport $transport;
    public readonly GoogleOAuth $oauth;

    public function __construct(string $root, string $origin)
    {
        $this->file = $root.'/google-sheets.enc';
        $this->key = base64_decode(getenv('INTEGRATION_ENCRYPTION_KEY') ?: '',true) ?: '';
        $this->transport = new GoogleTransport();
        $this->oauth = new GoogleOAuth($this->transport,$this,new ConnectorRegistry(),getenv('GOOGLE_CLIENT_ID') ?: '',
            getenv('GOOGLE_CLIENT_SECRET') ?: '',$origin,new LockFactory(new FlockStore()));
    }

    public function ready(): bool { return extension_loaded('openssl') && strlen($this->key)===32; }
    public function connected(): bool { return is_file($this->file); }

    public function put(string $connector, array $data): void
    {
        $this->requireStore($connector);
        $nonce = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt(json_encode($data,JSON_THROW_ON_ERROR),'aes-256-gcm',$this->key,OPENSSL_RAW_DATA,$nonce,$tag,$connector,16);
        if ($cipher===false) throw new \RuntimeException('Google credentials could not be encrypted.');
        (new Filesystem())->dumpFile($this->file,base64_encode($nonce.$tag.$cipher));
    }

    public function get(string $connector): ?array
    {
        $this->requireStore($connector);
        if (!$this->connected()) return null;
        $payload = base64_decode((string)file_get_contents($this->file),true);
        if ($payload===false || strlen($payload)<29) throw new \RuntimeException('Google credentials could not be read.');
        $json = openssl_decrypt(substr($payload,28),'aes-256-gcm',$this->key,OPENSSL_RAW_DATA,substr($payload,0,12),substr($payload,12,16),$connector);
        if ($json===false) throw new \RuntimeException('Google credentials could not be read. Restore your encryption key or reconnect.');
        return json_decode($json,true,32,JSON_THROW_ON_ERROR);
    }

    public function disconnect(): void { (new Filesystem())->remove($this->file); }

    public function export(string $spreadsheet, array $pages): void
    {
        if (!preg_match('/^[a-zA-Z0-9_-]{10,200}$/D',$spreadsheet) || count($pages)>999) {
            throw new \InvalidArgumentException('Enter a spreadsheet ID. Up to 999 published pages can be exported.');
        }
        $rows = [['Title','Path','Language','Updated']];
        uasort($pages,static fn(array $a,array $b):int=>strcmp($a['path'],$b['path']));
        foreach ($pages as $page) $rows[] = [$page['title'],$page['path'],$page['locale'],$page['updatedAt']];
        $url = 'https://sheets.googleapis.com/v4/spreadsheets/'.rawurlencode($spreadsheet).'/values/'.rawurlencode(self::RANGE).'?valueInputOption=RAW';
        $response = $this->transport->request('PUT',$url,['range'=>self::RANGE,'majorDimension'=>'ROWS',
            'values'=>array_pad($rows,1000,['','','',''])],$this->oauth->accessToken(self::CONNECTOR));
        if ($response['status']!==200) throw new \RuntimeException('Google rejected the export. Check the spreadsheet permissions and CareCMS tab.');
    }

    private function requireStore(string $connector): void
    {
        if ($connector!==self::CONNECTOR || !$this->ready()) throw new \RuntimeException('Google Sheets encryption is not configured.');
    }
}
