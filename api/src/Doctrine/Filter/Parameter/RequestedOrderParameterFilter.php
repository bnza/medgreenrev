<?php

namespace App\Doctrine\Filter\Parameter;

use ApiPlatform\Doctrine\Orm\Filter\FilterInterface;
use ApiPlatform\Doctrine\Orm\Filter\SortFilter;
use ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use ApiPlatform\Metadata\BackwardCompatibleFilterDescriptionTrait;
use ApiPlatform\Metadata\OpenApiParameterFilterInterface;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\Metadata\Parameter;
use ApiPlatform\Metadata\QueryParameter;
use ApiPlatform\OpenApi\Model\Parameter as OpenApiParameter;
use Doctrine\ORM\QueryBuilder;
use Symfony\Component\HttpFoundation\Request;

/**
 * Preserves the requested precedence of multiple order parameters. API Platform
 * applies individual parameters in metadata order, not request order, so the
 * first applicable parameter in metadata order coordinates sorting once in the
 * order submitted. Only explicitly configured fields are considered; standard
 * sorts are delegated to the native SortFilter.
 */
final class RequestedOrderParameterFilter implements FilterInterface, OpenApiParameterFilterInterface
{
    use BackwardCompatibleFilterDescriptionTrait;

    public function apply(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, ?Operation $operation = null, array $context = []): void
    {
        self::coordinate($queryBuilder, $queryNameGenerator, $resourceClass, $operation, $context);
    }

    public static function coordinate(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, ?Operation $operation = null, array $context = []): void
    {
        $parameter = $context['parameter'] ?? null;
        if (!$parameter instanceof QueryParameter || null === $operation) {
            return;
        }

        $request = $context['request'] ?? null;
        $queryParameters = $request instanceof Request ? $request->attributes->get('_api_query_parameters') : null;
        $order = is_array($queryParameters) ? ($queryParameters['order'] ?? null) : ($context['filters']['order'] ?? null);
        if (!is_array($order)) {
            return;
        }

        $parameters = [];
        $firstKey = null;
        $firstClass = null;
        foreach ($operation->getParameters() ?? [] as $key => $candidate) {
            if (!$candidate instanceof QueryParameter) {
                continue;
            }

            $filter = $candidate->getFilter();
            if (!$filter instanceof self && !$filter instanceof DynamicCollectionOrderParameterFilter) {
                continue;
            }

            $key = $candidate->getKey() ?? $key;
            if (!is_string($key) || !preg_match('/\Aorder\[([^\[\]]+)\]\z/', $key, $matches) || str_contains($matches[1], ':property')) {
                continue;
            }

            $value = $candidate->getValue();
            if (!array_key_exists($matches[1], $order) || !self::isDirection($order[$matches[1]]) || !self::isDirection($value)) {
                continue;
            }

            if ($filter instanceof self && null === ($candidate = self::isolateProperty($candidate))) {
                continue;
            }

            if (null === $firstKey) {
                $firstKey = $key;
                $firstClass = $candidate::class;
            }
            $parameters[$matches[1]] = $candidate;
        }

        if (null === $firstKey || $firstKey !== $parameter->getKey() || $firstClass !== $parameter::class) {
            return;
        }

        $sortFilter = new SortFilter();
        foreach ($order as $field => $_value) {
            if (!isset($parameters[$field])) {
                continue;
            }

            $candidate = $parameters[$field];
            $filter = $candidate->getFilter();
            if ($filter instanceof DynamicCollectionOrderParameterFilter) {
                $filter->applyForParameter($queryBuilder, $queryNameGenerator, $resourceClass, $operation, ['parameter' => $candidate] + $context);
            } else {
                $sortFilter->apply($queryBuilder, $queryNameGenerator, $resourceClass, $operation, ['parameter' => $candidate] + $context);
            }
        }
    }

    public function getOpenApiParameters(Parameter $parameter): OpenApiParameter|array|null
    {
        if (null === $parameter->getKey()) {
            return null;
        }

        return new OpenApiParameter(
            name: $parameter->getKey(),
            in: 'query',
            schema: ['type' => 'string', 'enum' => ['asc', 'desc']],
        );
    }

    private static function isDirection(mixed $value): bool
    {
        return is_string($value) && in_array(strtoupper($value), ['ASC', 'DESC'], true);
    }

    private static function isolateProperty(Parameter $parameter): ?Parameter
    {
        $property = $parameter->getProperty();
        if (null === $property || '' === $property) {
            return null;
        }

        $extraProperties = $parameter->getExtraProperties();
        $nestedProperties = $extraProperties['nested_properties_info'] ?? [];
        if (!is_array($nestedProperties)) {
            return null;
        }

        $nestedInfo = $nestedProperties[$property] ?? null;
        if (null !== $nestedInfo && !is_array($nestedInfo)) {
            return null;
        }

        if (str_contains($property, '.') && null === $nestedInfo) {
            return null;
        }

        return $parameter->withExtraProperties([
            ...$extraProperties,
            'nested_properties_info' => null === $nestedInfo ? [] : [$property => $nestedInfo],
        ]);
    }
}
