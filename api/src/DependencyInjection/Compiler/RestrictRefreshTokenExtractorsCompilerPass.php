<?php

namespace App\DependencyInjection\Compiler;

use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Restricts the gesdinet refresh-token extractor chain to the JSON body extractor.
 *
 * By default, the bundle also reads the refresh token from a `refresh_token` cookie
 * (sent automatically by browsers) and from the query string / form body (simple,
 * non-preflighted requests). Both would make /api/token/refresh and /api/token/invalidate
 * reachable by cross-site requests. Keeping only the JSON body extractor guarantees that
 * a refresh token is accepted only from a CORS-preflighted request.
 *
 * Must run after the bundle's AddExtractorsToChainCompilerPass (priority 0).
 */
final class RestrictRefreshTokenExtractorsCompilerPass implements CompilerPassInterface
{
    public const string CHAIN = 'gesdinet_jwt_refresh_token.request.extractor.chain';

    public const array ALLOWED = [
        'gesdinet_jwt_refresh_token.request.extractor.request_body',
    ];

    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasDefinition(self::CHAIN)) {
            throw new \LogicException(sprintf('Refresh token extractor chain "%s" is not defined: cannot restrict refresh token extractors.', self::CHAIN));
        }

        foreach (self::ALLOWED as $id) {
            if (!$container->hasDefinition($id)) {
                throw new \LogicException(sprintf('Allowed refresh token extractor "%s" is not defined.', $id));
            }
        }

        $chain = $container->getDefinition(self::CHAIN);
        $methodCalls = array_values(array_filter(
            $chain->getMethodCalls(),
            static fn (array $call): bool => 'addExtractor' !== $call[0]
                || in_array((string) $call[1][0], self::ALLOWED, true),
        ));

        $hasAllowedExtractor = array_any(
            $methodCalls,
            static fn (array $call): bool => 'addExtractor' === $call[0],
        );

        if (!$hasAllowedExtractor) {
            throw new \LogicException(sprintf('No allowed extractor is registered in "%s": refresh tokens could not be read.', self::CHAIN));
        }

        $chain->setMethodCalls($methodCalls);
    }
}
