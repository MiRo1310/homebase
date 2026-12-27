<?php

namespace App\Components\Datatable\Service;

use App\Components\Datatable\TableUniqueIdentifier;
use App\Enum\ChannelType;
use App\Enum\LevelType;
use App\Log\Service\LogService;
use Doctrine\ORM\Exception\ORMException;
use Doctrine\ORM\OptimisticLockException;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class TableCookieStore
{
    public function __construct(
        private LogService $logService
    )
    {
    }

    /**
     * @param Request $request
     * @param TableUniqueIdentifier $id
     * @return array<string, bool>|null
     * @throws ORMException
     * @throws OptimisticLockException
     */
    public function read(Request $request, TableUniqueIdentifier $id): ?array
    {
        try {
            $cookieValue = $request->cookies->getString($id->getIdentifier());
            if (empty($cookieValue)) {
                return null;
            }

            return json_decode($cookieValue, true);
        } catch (\Throwable $e) {
            $this->logService->add(LevelType::Error, ChannelType::TableCookieStore, $e->getMessage(), exception: $e);
            return null;
        }
    }

    /**
     * @param Response $response
     * @param TableUniqueIdentifier $id
     * @param array<string, bool> $visibleColumns
     * @return Response
     */
    public function write(Response $response, TableUniqueIdentifier $id, array $visibleColumns): Response
    {
        $json = json_encode($visibleColumns);

        if (!$json) {
            return $response;
        }

        $cookie = new Cookie($id->getIdentifier())
            ->withValue($json)
            ->withHttpOnly(true)
            ->withExpires(new \DateTimeImmutable('+1 year'));

        $response->headers->setCookie($cookie);
        return $response;
    }
}
