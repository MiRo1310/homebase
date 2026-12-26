<?php

namespace App\Release\Service;

use App\Entity\Device;
use App\Entity\ReleaseInfo;
use App\Enum\ChannelType;
use App\Enum\LevelType;
use App\Log\Service\LogService;
use App\Release\DockerCommand;
use App\Release\Enum\Application;
use App\Release\ReleaseParser;
use App\Repository\Device\DeviceByDeviceNameSpecification;
use App\Repository\Device\DeviceRepository;
use App\Repository\ReleaseInfo\ReleaseInfoByNameSpecification;
use App\Repository\ReleaseInfo\ReleaseInfoRepository;
use App\Ssh\SshConnection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class ReleaseService
{
    private const string DOCKER_HOST = "Docker";
    private const int MAX_UPDATE_MINUTES = 10;

    public function __construct(
        private readonly ReleaseInfoRepository  $releaseInfoRepository,
        private readonly HttpClientInterface    $httpClient,
        private readonly EntityManagerInterface $entityManager,
        private readonly SshConnection          $sshConnection,
        private readonly DeviceRepository       $deviceRepository,
        private readonly ReleaseParser          $releaseParser,
        private readonly LogService             $logService,
    )
    {
    }

    public function refreshAllReleases(): bool
    {
        $releases = $this->getDockerContainerReleases();
        $success = true;
        foreach (Application::cases() as $application) {
            $done = $this->refreshApplicationRelease($application, $releases);

            if ($success) {
                $success = $done;
            }
        }
        return $success;
    }

    /**
     * @param Application $application
     * @param array<string, string|null>|null $releases
     * @return bool
     */
    public function refreshApplicationRelease(Application $application, ?array $releases = null): bool
    {
        try {
            $containerReleases = $releases ?? $this->getDockerContainerReleases();

            $content = $this->getGithubRelease($application);

            $this->updateRelease(
                $application,
                installedVersion: $this->getCurrentReleaseByApplication($application, $containerReleases),
                tagName: $content["tag_name"],
                publishedAt: $content["published_at"]);
            return true;
        } catch (\Exception $exception) {
            $this->logService->add(LevelType::Error, ChannelType::ApplicationRefresh, $exception->getMessage(), null, null, $exception);
            return false;
        }
    }

    /**
     * @return null[]|string[]
     */
    private function getDockerContainerReleases(): array
    {
        return $this->releaseParser->parseContainerWithRelease($this->getInstalledDockerReleaseVersions());
    }

    /**
     * @param Application $application
     * @param array<string, string|null> $dockerContainers
     * @return string|null
     */
    private function getCurrentReleaseByApplication(Application $application, array $dockerContainers): string|null
    {
        return $dockerContainers[$application->dockerName()] ?: null;
    }

    private function getInstalledDockerReleaseVersions(): string|null
    {
        $device = $this->getDockerDevice();
        if (!$device) {
            return null;
        }
        $connection = $this->sshConnection->connection($device->getHost(), $device->getUsername(), $device->getPort());

        return $connection->exec(DockerCommand::CONTAINER_VERSIONS);
    }


    /**
     * @param string|null $publishedAt
     * @return \DateTimeImmutable|null
     * @throws \DateMalformedStringException
     */
    private function getDateTimeImmutable(?string $publishedAt): ?\DateTimeImmutable
    {
        return $publishedAt ? new \DateTimeImmutable($publishedAt) : null;
    }

    private function updateRelease(Application $urlType, ?string $installedVersion = null, ?string $tagName = null, ?string $publishedAt = null): void
    {
        $name = $urlType->containerName();
        /** @var ReleaseInfo|null $releaseInfo */
        $releaseInfo = $this->releaseInfoRepository->findOneBySpecification(new ReleaseInfoByNameSpecification($name));

        if ($releaseInfo === null) {
            $releaseInfo = new ReleaseInfo($name);
            $releaseInfo->markChecked($tagName, $installedVersion, $this->getDateTimeImmutable($publishedAt));
            $this->entityManager->persist($releaseInfo);
            $this->entityManager->flush();
            return;
        }
        $releaseInfo->markChecked($tagName, $installedVersion, $this->getDateTimeImmutable($publishedAt));
        $this->entityManager->flush();
    }

    private function getGithubRelease(Application $urlType): mixed
    {
        $response = $this->httpClient->request("GET", $urlType->githubUrls(), [
            "headers" => [
                'Accept' => 'application/vnd.github+json',
                'User-Agent' => 'homebase-release-check',
                'X-GitHub-Api-Version' => '2022-11-28',
            ]
        ]);

        return json_decode($response->getContent(), true);
    }

    /**
     * @return array<string,array{latest: ?string, installed: ?string}>
     */
    public function getReleaseInfos(): array
    {
        $releases = [
        ];

        foreach (Application::cases() as $application) {
            $containerName = $application->containerName();
            /** @var ReleaseInfo|null $releaseInfo */
            $releaseInfo = $this->releaseInfoRepository->findOneBySpecification(new ReleaseInfoByNameSpecification($containerName));
            $releases = $this->getReleasesForApplication($releases, $releaseInfo);
        }

        return $releases;
    }

    /**
     * @param array<string, array{'latest':string|null, 'installed':string|null}> $releases
     * @param ReleaseInfo|null $releaseInfo
     * @return array<string, array{'latest':string|null, 'installed':string|null}>
     */
    private function getReleasesForApplication(array $releases, ?ReleaseInfo $releaseInfo): array
    {
        if (!$releaseInfo) {
            return $releases;
        }

        $releases[$releaseInfo->getName()] = [
            "latest" => $releaseInfo->getLatestVersion(),
            "installed" => $releaseInfo->getInstalledVersion()
        ];

        return $releases;
    }

    public function updateApplication(string $application): int|null
    {
        $app = Application::tryFrom($application);
        if (!$app) {
            return null;
        }
        $device = $this->getDockerDevice();
        if (!$device) {
            return null;
        }

        $releaseInfo = $this->releaseInfoRepository->findOneBySpecification(new ReleaseInfoByNameSpecification($app->containerName()));
        $releaseInfo?->updateStarted();
        $this->entityManager->flush();

        $connection = $this->sshConnection->connection($device->getHost(), $device->getUsername(), $device->getPort());
        $connection->exec("sudo -n /opt/update-app " . $app->value);
        return $connection->getExitStatus();
    }

    /**
     * @return Device|null
     */
    public function getDockerDevice(): ?Device
    {
        /** @var Device|null $device */
        $device = $this->deviceRepository->findOneBySpecification(new DeviceByDeviceNameSpecification(self::DOCKER_HOST));
        return $device;
    }

    public function recheckApplicationRelease(Application $application): bool
    {
        /** @var ReleaseInfo|null $releaseInfo */
        $releaseInfo = $this->releaseInfoRepository->findOneBySpecification(new ReleaseInfoByNameSpecification($application->containerName()));

        $updateStartedAt = $releaseInfo?->getUpdateStartedAt();
        if ($updateStartedAt === null) {
            return true;
        }

        if ($updateStartedAt < new \DateTimeImmutable()->modify("-" . self::MAX_UPDATE_MINUTES . "minutes")) {

            $this->refreshApplicationRelease($application);
            $releaseInfo->updateFinished();
            $this->entityManager->flush();
            if ($releaseInfo->hasUpdates()) {
                $this->logService->add(LevelType::Error, ChannelType::ApplicationUpdate, "Anwendung wurde nicht erfolgreich aktualisiert");
                return false;
            }
            return true;
        }

        return $this->refreshApplicationRelease($application);
    }

    public function recheckAllApplicationReleasesWithUpdateStartedAt(): bool
    {
        $success = true;
        foreach (Application::cases() as $application) {
            if (!$this->recheckApplicationRelease($application)) {
                $success = false;
            };
        }
        return $success;
    }
}
