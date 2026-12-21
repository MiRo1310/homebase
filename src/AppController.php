<?php

namespace App;

use App\Entity\Device;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;

abstract class AppController extends AbstractController
{


    protected function hasValidToken(Request $request, string $csfrId): bool
    {
        $token = $request->headers->get('X-CSRF-Token') ?? $request->request->get('_token');

        if (!is_string($token) || !$this->isCsrfTokenValid($csfrId, $token)) {
            $this->addFlash("error", 'Sitzung abgelaufen, bitte Seite neu laden.');
            return false;
        }
        return true;
    }

    /**
     * @param string $distribution
     * @param list<Device> $devices
     * @return list<Device>
     */
    protected function filterDevicesByDistribution(string $distribution, array $devices): array
    {
        return array_values(array_filter($devices, fn(Device $device) => $device->getResource()?->getOsId() === $distribution));
    }

}
