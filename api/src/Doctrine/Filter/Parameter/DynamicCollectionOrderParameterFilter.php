<?php

namespace App\Doctrine\Filter\Parameter;

use ApiPlatform\Doctrine\Orm\Filter\FilterInterface;
use ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use ApiPlatform\Metadata\BackwardCompatibleFilterDescriptionTrait;
use ApiPlatform\Metadata\OpenApiParameterFilterInterface;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\Metadata\Parameter;
use ApiPlatform\OpenApi\Model\Parameter as OpenApiParameter;
use Doctrine\ORM\QueryBuilder;

/**
 * Orders by aggregate values from a to-many association without multiplying root rows.
 *
 * The current parameter's filter context supplies the lower and upper property paths;
 * ascending order uses MIN(lower) and descending order uses MAX(upper). The requested-order
 * coordinator applies this alongside ordinary sort parameters in the order submitted.
 */
final class DynamicCollectionOrderParameterFilter implements FilterInterface, OpenApiParameterFilterInterface
{
    use BackwardCompatibleFilterDescriptionTrait;

    public function apply(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, ?Operation $operation = null, array $context = []): void
    {
        RequestedOrderParameterFilter::coordinate($queryBuilder, $queryNameGenerator, $resourceClass, $operation, $context);
    }

    /** Applies a single validated parameter without re-entering the coordinator. */
    public function applyForParameter(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, ?Operation $operation = null, array $context = []): void
    {
        $parameter = $context['parameter'] ?? null;
        if (!$parameter instanceof Parameter || !is_string($value = $parameter->getValue())) {
            return;
        }

        $filterContext = $parameter->getFilterContext();
        $lowerProperty = is_array($filterContext) ? ($filterContext['lowerProperty'] ?? null) : null;
        $upperProperty = is_array($filterContext) ? ($filterContext['upperProperty'] ?? null) : null;
        if (!is_string($lowerProperty) || '' === $lowerProperty || !is_string($upperProperty) || '' === $upperProperty) {
            return;
        }

        $direction = strtoupper($value);
        if (!in_array($direction, ['ASC', 'DESC'], true)) {
            return;
        }

        $isAsc = 'ASC' === $direction;
        $parts = explode('.', $isAsc ? $lowerProperty : $upperProperty);
        $field = array_pop($parts);
        $aggregate = $isAsc ? 'MIN' : 'MAX';
        $rootAlias = $queryBuilder->getRootAliases()[0];
        $rootEntity = $queryBuilder->getRootEntities()[0];
        $em = $queryBuilder->getEntityManager();

        $subQb = $em->createQueryBuilder();
        $subAlias = $queryNameGenerator->generateJoinAlias('sort_sub');
        $subQb->from($rootEntity, $subAlias);
        $currentAlias = $subAlias;
        $currentEntity = $rootEntity;

        foreach ($parts as $part) {
            $metadata = $em->getClassMetadata($currentEntity);
            $targetEntity = $metadata->getAssociationMapping($part)->targetEntity;
            $nextAlias = $queryNameGenerator->generateJoinAlias('sort_sub');
            $subQb->join("$currentAlias.$part", $nextAlias);
            $currentEntity = $targetEntity;
            $currentAlias = $nextAlias;
        }

        $subQb->select("$aggregate($currentAlias.$field)")
            ->where("$subAlias = $rootAlias");

        $orderAlias = $queryNameGenerator->generateParameterName('sort_'.$field);
        $queryBuilder
            ->addSelect('('.$subQb->getDQL().') AS HIDDEN '.$orderAlias)
            ->addOrderBy($orderAlias, $direction);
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
}
