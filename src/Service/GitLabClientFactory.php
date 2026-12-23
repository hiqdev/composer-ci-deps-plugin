<?php declare(strict_types=1);

namespace hiqdev\ComposerCiDeps\Service;

use Gitlab\Client;
use RuntimeException;

class GitLabClientFactory
{
    public function create(string $host): Client
    {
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
}
