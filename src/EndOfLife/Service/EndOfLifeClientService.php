<?php

namespace App\EndOfLife\Service;

use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

class EndOfLifeClientService
{
    const API_URL = "https://endoflife.date/api/v1/products/";

    public function __construct(private HttpClientInterface $httpClient)
    {
    }

    private function fetchEndOfLifeForOs(string $osId): ResponseInterface
    {
        return $this->httpClient->request("GET", self::API_URL . $osId);
    }

    public function getEolDate(string $osId, string $versionId): ?\DateTimeImmutable
    {
        dd($this->fetchEndOfLifeForOs($osId)->toArray()["result"]["releases"]);
    }
}
