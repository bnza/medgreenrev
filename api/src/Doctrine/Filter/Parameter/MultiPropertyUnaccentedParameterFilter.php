<?php

namespace App\Doctrine\Filter\Parameter;

use ApiPlatform\Doctrine\Orm\Filter\FilterInterface;
use ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use ApiPlatform\Metadata\BackwardCompatibleFilterDescriptionTrait;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\Metadata\Parameter;
use Doctrine\ORM\QueryBuilder;

/**
 * Applies one case- and accent-insensitive contains search across configured string properties.
 *
 * Property paths come from the current parameter's filter context. Multiple fields are ORed,
 * and dotted association paths are joined as needed.
 */
final class MultiPropertyUnaccentedParameterFilter implements FilterInterface
{
    use BackwardCompatibleFilterDescriptionTrait;

    public function apply(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, ?Operation $operation = null, array $context = []): void
    {
        $parameter = $context['parameter'] ?? null;
        if (!$parameter instanceof Parameter || !is_scalar($parameter->getValue())) {
            return;
        }

        $filterContext = $parameter->getFilterContext();
        $properties = is_array($filterContext) ? ($filterContext['properties'] ?? null) : null;
        if (!is_array($properties)) {
            return;
        }

        $search = trim((string) $parameter->getValue());
        $rootAlias = $queryBuilder->getRootAliases()[0] ?? null;
        if ('' === $search || null === $rootAlias) {
            return;
        }

        $entityManager = $queryBuilder->getEntityManager();
        $conditions = [];
        foreach ($properties as $property) {
            if (!is_string($property) || '' === $property) {
                continue;
            }

            $segments = explode('.', $property);
            $field = array_pop($segments);
            $metadata = $entityManager->getClassMetadata($resourceClass);
            foreach ($segments as $segment) {
                if ('' === $segment || !$metadata->hasAssociation($segment)) {
                    continue 2;
                }

                $metadata = $entityManager->getClassMetadata($metadata->getAssociationTargetClass($segment));
            }

            if ('' === $field || !$metadata->hasField($field) || !in_array($metadata->getTypeOfField($field), ['string', 'text', 'ascii_string'], true)) {
                continue;
            }

            $alias = $rootAlias;
            foreach ($segments as $segment) {
                $path = $alias.'.'.$segment;
                $joinAlias = null;
                foreach ($queryBuilder->getDQLPart('join') as $joins) {
                    foreach ($joins as $join) {
                        if ($path === $join->getJoin() && 'LEFT' === strtoupper($join->getJoinType()) && null === $join->getCondition()) {
                            $joinAlias = $join->getAlias();
                            break 2;
                        }
                    }
                }

                if (null === $joinAlias) {
                    do {
                        $joinAlias = $queryNameGenerator->generateJoinAlias($segment);
                    } while (in_array($joinAlias, $queryBuilder->getAllAliases(), true));

                    $queryBuilder->leftJoin($path, $joinAlias);
                }

                $alias = $joinAlias;
            }

            do {
                $parameterName = $queryNameGenerator->generateParameterName($field);
            } while (null !== $queryBuilder->getParameter($parameterName));

            $conditions[] = sprintf('LOWER(unaccented(%s.%s)) LIKE LOWER(unaccented(:%s))', $alias, $field, $parameterName);
            $queryBuilder->setParameter($parameterName, '%'.strtolower($search).'%');
        }

        if ([] !== $conditions) {
            $queryBuilder->andWhere($queryBuilder->expr()->orX(...$conditions));
        }
    }
}
