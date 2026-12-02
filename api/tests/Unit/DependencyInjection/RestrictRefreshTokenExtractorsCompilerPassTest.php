<?php

namespace App\Tests\Unit\DependencyInjection;

use App\DependencyInjection\Compiler\RestrictRefreshTokenExtractorsCompilerPass;
use Gesdinet\JWTRefreshTokenBundle\Request\Extractor\ChainExtractor;
use Gesdinet\JWTRefreshTokenBundle\Request\Extractor\RequestBodyExtractor;
use Gesdinet\JWTRefreshTokenBundle\Request\Extractor\RequestCookieExtractor;
use Gesdinet\JWTRefreshTokenBundle\Request\Extractor\RequestParameterExtractor;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

class RestrictRefreshTokenExtractorsCompilerPassTest extends TestCase
{
    private const string BODY = 'gesdinet_jwt_refresh_token.request.extractor.request_body';
    private const string PARAMETER = 'gesdinet_jwt_refresh_token.request.extractor.request_parameter';
    private const string COOKIE = 'gesdinet_jwt_refresh_token.request.extractor.request_cookie';
    private const string CUSTOM = 'app.custom_refresh_token_extractor';

    private function createContainer(bool $withChain = true, bool $withBody = true): ContainerBuilder
    {
        $container = new ContainerBuilder();

        if ($withBody) {
            $container->register(self::BODY, RequestBodyExtractor::class);
        }
        $container->register(self::PARAMETER, RequestParameterExtractor::class);
        $container->register(self::COOKIE, RequestCookieExtractor::class);
        $container->register(self::CUSTOM, RequestCookieExtractor::class);

        if ($withChain) {
            $chain = $container->register(RestrictRefreshTokenExtractorsCompilerPass::CHAIN, ChainExtractor::class);
            foreach ([self::BODY, self::PARAMETER, self::COOKIE] as $id) {
                $chain->addMethodCall('addExtractor', [new Reference($id)]);
            }
        }

        return $container;
    }

    /**
     * @return string[]
     */
    private function getChainExtractorIds(ContainerBuilder $container): array
    {
        return array_map(
            static fn (array $call): string => (string) $call[1][0],
            array_filter(
                $container->getDefinition(RestrictRefreshTokenExtractorsCompilerPass::CHAIN)->getMethodCalls(),
                static fn (array $call): bool => 'addExtractor' === $call[0],
            ),
        );
    }

    public function testOnlyRequestBodyExtractorIsKept(): void
    {
        $container = $this->createContainer();

        new RestrictRefreshTokenExtractorsCompilerPass()->process($container);

        $this->assertSame([self::BODY], array_values($this->getChainExtractorIds($container)));
    }

    public function testCustomExtractorIsRemoved(): void
    {
        $container = $this->createContainer();
        $container->getDefinition(RestrictRefreshTokenExtractorsCompilerPass::CHAIN)
            ->addMethodCall('addExtractor', [new Reference(self::CUSTOM)]);

        new RestrictRefreshTokenExtractorsCompilerPass()->process($container);

        $this->assertSame([self::BODY], array_values($this->getChainExtractorIds($container)));
    }

    public function testOtherMethodCallsArePreserved(): void
    {
        $container = $this->createContainer();
        $container->getDefinition(RestrictRefreshTokenExtractorsCompilerPass::CHAIN)
            ->addMethodCall('setSomething', [new Reference(self::COOKIE)]);

        new RestrictRefreshTokenExtractorsCompilerPass()->process($container);

        $methods = array_column(
            $container->getDefinition(RestrictRefreshTokenExtractorsCompilerPass::CHAIN)->getMethodCalls(),
            0
        );
        $this->assertSame(['addExtractor', 'setSomething'], $methods);
    }

    public function testMissingChainThrows(): void
    {
        $container = $this->createContainer(withChain: false);

        $this->expectException(\LogicException::class);

        new RestrictRefreshTokenExtractorsCompilerPass()->process($container);
    }

    public function testMissingRequestBodyExtractorThrows(): void
    {
        $container = $this->createContainer(withBody: false);

        $this->expectException(\LogicException::class);

        new RestrictRefreshTokenExtractorsCompilerPass()->process($container);
    }

    public function testChainWithoutAllowedExtractorCallThrows(): void
    {
        $container = $this->createContainer();
        $container->getDefinition(RestrictRefreshTokenExtractorsCompilerPass::CHAIN)->setMethodCalls([
            ['addExtractor', [new Reference(self::COOKIE)]],
        ]);

        $this->expectException(\LogicException::class);

        new RestrictRefreshTokenExtractorsCompilerPass()->process($container);
    }
}
