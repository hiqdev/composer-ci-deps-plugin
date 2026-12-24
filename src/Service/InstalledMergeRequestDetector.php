<?php declare(strict_types=1);

namespace hiqdev\ComposerCiDeps\Service;

use Composer\Composer;
use cweagans\Composer\Patch;

/**
 * Tells whether the installed version of a package already contains the GitLab merge request.
 */
final class InstalledMergeRequestDetector
{
    public function __construct(
        readonly private Composer $composer,
        readonly private GitLabClientFactory $clientFactory,
        readonly private GitShellService $gitShell
    ) {}

    public function isInstalled(Patch $patch): bool
    {
        if (!isset($patch->extra['gitlab'])) {
            return false;
        }

        return $this->gitShell->isCommitInHistory(
            $this->getInstalledPackagePath($patch),
            $this->getLandedCommit($patch)
        );
    }

    private function getLandedCommit(Patch $patch): string
    {
        $mrInfo = (new GitLabMergeRequestUrlParser())->parse($patch->url);
        $mergeRequest = $this->clientFactory->create($mrInfo->host)
            ->mergeRequests()
            ->show($mrInfo->projectPath, $mrInfo->mergeRequestIid);

        return $mergeRequest['merge_commit_sha']
            ?? $mergeRequest['squash_commit_sha']
            ?? $mergeRequest['sha'];
    }

    private function getInstalledPackagePath(Patch $patch): string
    {
        $package = $this->composer->getRepositoryManager()
            ->getLocalRepository()
            ->findPackage($patch->package, '*');

        return $this->composer->getInstallationManager()->getInstallPath($package);
    }
}
