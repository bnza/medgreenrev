<?php

namespace App\Doctrine\Filter\Parameter;

use ApiPlatform\Doctrine\Orm\Filter\FilterInterface;
use ApiPlatform\Doctrine\Orm\NestedPropertyHelperTrait;
use ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use ApiPlatform\Metadata\BackwardCompatibleFilterDescriptionTrait;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\Metadata\Parameter;
use Doctrine\ORM\Query\Expr\Join;
use Doctrine\ORM\QueryBuilder;

final class UnaccentedParameterFilter implements FilterInterface
{
    use BackwardCompatibleFilterDescriptionTrait;
    use NestedPropertyHelperTrait;

    public function apply(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, ?Operation $operation = null, array $context = []): void
    {
        $parameter = $context['parameter'] ?? null;
        if (!$parameter instanceof Parameter) {
            return;
        }

        $property = $parameter->getProperty();
        $value = $parameter->getValue();
        if (null === $property || '' === $property || !is_scalar($value)) {
            return;
        }

        $extraProperties = $parameter->getExtraProperties();
        $nestedProperties = $extraProperties['nested_properties_info'] ?? [];
        $nestedInfo = null;

        if (str_contains($property, '.') && is_array($nestedProperties)) {
            foreach ($nestedProperties as $path => $info) {
                if (!is_array($info) || !isset($info['converted_relation_segments'], $info['relation_classes'], $info['leaf_property']) || !is_array($info['converted_relation_segments']) || !is_array($info['relation_classes']) || !is_string($info['leaf_property'])) {
                    continue;
                }

                $segments = $info['converted_relation_segments'];
                if (!array_is_list($segments) || !array_is_list($info['relation_classes']) || [] === $segments || count($segments) !== count($info['relation_classes']) || count(explode('.', $property)) !== count($segments) + 1 || '' === $info['leaf_property'] || str_contains($info['leaf_property'], '.')) {
                    continue;
                }

                if (array_filter($segments, static fn ($segment) => !is_string($segment) || '' === $segment || str_contains($segment, '.')) || array_filter($info['relation_classes'], static fn ($class) => !is_string($class) || '' === $class)) {
                    continue;
                }

                if ($path === $property || implode('.', [...$segments, $info['leaf_property']]) === $property) {
                    $nestedInfo = $info;
                    break;
                }
            }
        }

        if (str_contains($property, '.') && null === $nestedInfo) {
            return;
        }

        if (null !== $nestedInfo) {
            $segments = $nestedInfo['converted_relation_segments'];
            foreach (array_slice($segments, 0, -1, true) as $index => $segment) {
                if (!$queryBuilder->getEntityManager()->getClassMetadata($nestedInfo['relation_classes'][$index])->hasAssociation($segment)) {
                    return;
                }
            }
        }

        if (null === $nestedInfo && isset($extraProperties['query_property']) && (!is_string($extraProperties['query_property']) || str_contains($extraProperties['query_property'], '.'))) {
            return;
        }

        $parameter = $parameter->withExtraProperties([
            ...$extraProperties,
            'nested_properties_info' => null === $nestedInfo ? [] : [$property => $nestedInfo],
        ]);

        $alias = $queryBuilder->getRootAliases()[0];
        [$alias, $field] = $this->addNestedParameterJoins($property, $alias, $queryBuilder, $queryNameGenerator, $parameter, Join::LEFT_JOIN);
        $parameterName = $queryNameGenerator->generateParameterName($field);

        $queryBuilder
            ->andWhere(sprintf('LOWER(unaccented(%s.%s)) LIKE LOWER(unaccented(:%s))', $alias, $field, $parameterName))
            ->setParameter($parameterName, "%$value%");
    }
}
