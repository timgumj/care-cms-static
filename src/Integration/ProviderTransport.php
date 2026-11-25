<?php
namespace App\Integration;

interface ProviderTransport
{
    /** Returns status and parsed JSON only; secrets and raw provider responses must not enter logs. */
    public function request(string $method,string $url,array $body=[],?string $token=null,bool $form=false): array;
}
