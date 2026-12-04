<?php

namespace App\Doctrine\Filter\Parameter;

use ApiPlatform\Doctrine\Orm\Filter\FilterInterface;
use ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use ApiPlatform\Metadata\BackwardCompatibleFilterDescriptionTrait;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\Metadata\Parameter;
use ApiPlatform\State\ParameterNotFound;
use App\Entity\Data\Join\Analysis\AnalysisZooBone;
use Doctrine\ORM\QueryBuilder;

final class BitmapParameterFilter implements FilterInterface
{
    use BackwardCompatibleFilterDescriptionTrait;

    public function apply(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, ?Operation $operation = null, array $context = []): void
    {
        $parameter = $context['parameter'] ?? null;
        if (!$parameter instanceof Parameter || AnalysisZooBone::class !== $resourceClass || 'subject.endsPreserved' !== $parameter->getProperty()) {
            return;
        }

        $property = $parameter->getProperty();
        $value = $parameter->getValue();
        if ($value instanceof ParameterNotFound) {
            return;
        }
        $strategies = is_array($value) ? $value : ['and' => $value];
        $entityManager = $queryBuilder->getEntityManager();
        $rootAlias = $queryBuilder->getRootAliases()[0];

        foreach ($strategies as $strategy => $bitmask) {
            if (!in_array($strategy, ['and', 'any'], true) || null === $bitmask || '' === $bitmask) {
                continue;
            }

            if (is_string($bitmask) && preg_match('#/(\d+)$#', $bitmask, $matches)) {
                $bitmask = $matches[1];
            }

            $bitmask = (int) $bitmask;
            if ($bitmask <= 0) {
                continue;
            }

            $metadata = $entityManager->getClassMetadata($resourceClass);
            $alias = $rootAlias;
            $segments = explode('.', $property);
            foreach (array_slice($segments, 0, -1) as $segment) {
                if (!$metadata->hasAssociation($segment)) {
                    continue 2;
                }

                $joinAlias = $queryNameGenerator->generateJoinAlias($segment);
                $queryBuilder->leftJoin("$alias.$segment", $joinAlias);
                $alias = $joinAlias;
                $metadata = $entityManager->getClassMetadata($metadata->getAssociationTargetClass($segment));
            }

            $field = end($segments);
            if (!is_string($field) || (!$metadata->hasAssociation($field) && !$metadata->hasField($field))) {
                continue;
            }

            $fieldExpression = $metadata->hasAssociation($field)
                ? sprintf('IDENTITY(%s.%s)', $alias, $field)
                : sprintf('%s.%s', $alias, $field);
            $parameterName = $queryNameGenerator->generateParameterName($property.'_'.$strategy);

            if ('and' === $strategy) {
                $queryBuilder
                    ->andWhere(sprintf('BIT_AND(%s, :%s) = :%s', $fieldExpression, $parameterName, $parameterName))
                    ->setParameter($parameterName, $bitmask);
            } else {
                $queryBuilder
                    ->andWhere(sprintf('BIT_AND(%s, :%s) > 0', $fieldExpression, $parameterName))
                    ->setParameter($parameterName, $bitmask);
            }
        }
    }
}
