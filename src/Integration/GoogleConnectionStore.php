<?php
namespace App\Integration;

interface GoogleConnectionStore
{
    public function ready(): bool;
    public function put(string $connector, array $data): void;
    public function get(string $connector): ?array;
}
