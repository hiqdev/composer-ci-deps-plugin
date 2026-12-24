<?php declare(strict_types=1);

namespace hiqdev\ComposerCiDeps\tests\unit\Service;

use Gitlab\Client;
use hiqdev\ComposerCiDeps\Service\GitLabClientFactory;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class GitLabClientFactoryTest extends TestCase
{
    private const VARIABLES = ['GITLAB_REPO_ACCESS_TOKEN', 'GITLAB_REPO_HOST', 'CI_SERVER_HOST'];

    private array $originalValues = [];

    protected function setUp(): void
    {
        foreach (self::VARIABLES as $name) {
            $this->originalValues[$name] = getenv($name);
            putenv($name);
        }
        putenv('GITLAB_REPO_ACCESS_TOKEN=test-token');
    }

    protected function tearDown(): void
    {
        foreach ($this->originalValues as $name => $value) {
            putenv($value === false ? $name : "{$name}={$value}");
        }
    }

    public function testCiServerHostIsAcceptedByDefault(): void
    {
        putenv('CI_SERVER_HOST=gitlab.example.com');

        $this->assertInstanceOf(Client::class, (new GitLabClientFactory())->create('gitlab.example.com'));
    }

    public function testConfiguredHostReplacesCiServerHost(): void
    {
        putenv('CI_SERVER_HOST=ci.example.com');
        putenv('GITLAB_REPO_HOST=gitlab.example.com');

        $this->assertInstanceOf(Client::class, (new GitLabClientFactory())->create('gitlab.example.com'));
        $this->expectException(RuntimeException::class);
        (new GitLabClientFactory())->create('ci.example.com');
    }

    /**
     * @dataProvider otherHosts
     */
    public function testOtherHostIsRejected(string $host): void
    {
        putenv('CI_SERVER_HOST=gitlab.example.com');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('is not supported');
        (new GitLabClientFactory())->create($host);
    }

    public function otherHosts(): array
    {
        return [
            'another host'             => ['gitlab.example.org'],
            'trusted host as a prefix' => ['gitlab.example.com.example.org'],
            'trusted host as a login'  => ['gitlab.example.com@example.org'],
            'another port'             => ['gitlab.example.com:8443'],
        ];
    }

    public function testNoHostIsAcceptedWhenNoneIsConfigured(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('GITLAB_REPO_HOST');
        (new GitLabClientFactory())->create('gitlab.example.com');
    }
}
