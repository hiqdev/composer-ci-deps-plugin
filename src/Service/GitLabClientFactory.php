<?php declare(strict_types=1);

namespace hiqdev\ComposerCiDeps\Service;

use Gitlab\Client;
use RuntimeException;

class GitLabClientFactory
{
    private const HOST_VARIABLE = 'GITLAB_REPO_HOST';
    private const CI_HOST_VARIABLE = 'CI_SERVER_HOST';

    public function create(string $host): Client
    {
        $this->assertHostIsTrusted($host);

        $client = new Client();
        $client->authenticate($this->getToken(), Client::AUTH_HTTP_TOKEN);
        $client->setUrl("https://{$host}");

        return $client;
    }

    public function getToken(): string
    {
        $token = getenv('GITLAB_REPO_ACCESS_TOKEN');
        if (empty($token)) {
            throw new RuntimeException('GITLAB_REPO_ACCESS_TOKEN environment variable is not set');
        }

        return $token;
    }

    private function assertHostIsTrusted(string $host): void
    {
        $trustedHost = getenv(self::HOST_VARIABLE) ?: getenv(self::CI_HOST_VARIABLE);
        if (empty($trustedHost)) {
            throw new RuntimeException(sprintf(
                'Neither %s nor %s environment variable is set',
                self::HOST_VARIABLE,
                self::CI_HOST_VARIABLE
            ));
        }

        if (strcasecmp($host, $trustedHost) !== 0) {
            throw new RuntimeException("GitLab host {$host} is not supported, expected {$trustedHost}");
        }
    }
}
