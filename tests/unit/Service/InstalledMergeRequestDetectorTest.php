<?php declare(strict_types=1);

namespace hiqdev\ComposerCiDeps\tests\unit\Service;

use Composer\Composer;
use Composer\Installer\InstallationManager;
use Composer\Package\Package;
use Composer\Repository\InstalledArrayRepository;
use Composer\Repository\RepositoryManager;
use Composer\Util\Filesystem;
use cweagans\Composer\Patch;
use Gitlab\Api\MergeRequests;
use Gitlab\Client;
use hiqdev\ComposerCiDeps\Service\GitLabClientFactory;
use hiqdev\ComposerCiDeps\Service\GitShellService;
use hiqdev\ComposerCiDeps\Service\InstalledMergeRequestDetector;
use PHPUnit\Framework\TestCase;

class InstalledMergeRequestDetectorTest extends TestCase
{
    private const PACKAGE = 'vendor/package';

    private string $packagePath;

    protected function setUp(): void
    {
        $this->packagePath = sys_get_temp_dir() . '/' . uniqid('installed-package-');
        mkdir($this->packagePath);
        $this->git('init --quiet');
        $this->commit('initial');
    }

    protected function tearDown(): void
    {
        (new Filesystem())->removeDirectory($this->packagePath);
    }

    public function testMergeRequestMergedIntoInstalledBranchIsInstalled(): void
    {
        $mergeCommit = $this->commit('merge request');
        $this->commit('later work');

        $this->assertTrue($this->isInstalled($mergeCommit));
    }

    public function testMergeRequestMergedIntoAnotherBranchIsNotInstalled(): void
    {
        $installedCommit = $this->git('rev-parse HEAD');
        $this->git('checkout --quiet -b another-branch');
        $mergeCommit = $this->commit('merge request');
        $this->git("checkout --quiet {$installedCommit}");

        $this->assertFalse($this->isInstalled($mergeCommit));
    }

    private function isInstalled(string $mergeCommit): bool
    {
        $detector = new InstalledMergeRequestDetector(
            $this->createComposer(),
            $this->createClientFactory(['state' => 'merged', 'merge_commit_sha' => $mergeCommit]),
            new GitShellService()
        );

        $patch = new Patch();
        $patch->package = self::PACKAGE;
        $patch->url = 'https://gitlab.example.com/vendor/package/-/merge_requests/42';
        $patch->extra = ['gitlab' => true];

        return $detector->isInstalled($patch);
    }

    private function createComposer(): Composer
    {
        $repositoryManager = $this->createMock(RepositoryManager::class);
        $repositoryManager->method('getLocalRepository')->willReturn(
            new InstalledArrayRepository([new Package(self::PACKAGE, 'dev-master', 'dev-master')])
        );
        $installationManager = $this->createMock(InstallationManager::class);
        $installationManager->method('getInstallPath')->willReturn($this->packagePath);

        $composer = new Composer();
        $composer->setRepositoryManager($repositoryManager);
        $composer->setInstallationManager($installationManager);

        return $composer;
    }

    private function createClientFactory(array $mergeRequest): GitLabClientFactory
    {
        $mergeRequests = $this->createMock(MergeRequests::class);
        $mergeRequests->method('show')->willReturn($mergeRequest);
        $client = $this->createMock(Client::class);
        $client->method('mergeRequests')->willReturn($mergeRequests);
        $clientFactory = $this->createMock(GitLabClientFactory::class);
        $clientFactory->method('create')->willReturn($client);

        return $clientFactory;
    }

    private function commit(string $message): string
    {
        $this->git('-c user.name=Test -c user.email=test@example.com -c commit.gpgsign=false commit --quiet --allow-empty -m ' . escapeshellarg($message));

        return $this->git('rev-parse HEAD');
    }

    private function git(string $arguments): string
    {
        exec('git -C ' . escapeshellarg($this->packagePath) . " {$arguments} 2>&1", $output, $code);
        $this->assertSame(0, $code, implode("\n", $output));

        return implode("\n", $output);
    }
}
