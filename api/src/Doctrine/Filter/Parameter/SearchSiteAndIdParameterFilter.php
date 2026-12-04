<?php

namespace App\Doctrine\Filter\Parameter;

use ApiPlatform\Doctrine\Orm\Filter\FilterInterface;
use ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use ApiPlatform\Metadata\BackwardCompatibleFilterDescriptionTrait;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\Metadata\Parameter;
use Doctrine\ORM\QueryBuilder;

/** Searches by up to two site-code and identifier suffixes, combined with AND. */
final class SearchSiteAndIdParameterFilter implements FilterInterface
{
    use BackwardCompatibleFilterDescriptionTrait;

    public function apply(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, ?Operation $operation = null, array $context = []): void
    {
        $parameter = $context['parameter'] ?? null;
        if (!$parameter instanceof Parameter || !is_scalar($parameter->getValue())) {
            return;
        }

        $value = trim((string) $parameter->getValue());
        if (empty($value)) {
            return;
        }

        $chunks = array_slice(array_filter(preg_split('/\W+/', $value), static fn ($chunk) => !empty($chunk)), 0, 2);
        if ([] === $chunks) {
            return;
        }

        $root = $queryBuilder->getRootAliases()[0];
        $siteAlias = null;
        foreach ($chunks as $chunk) {
            if (is_numeric($chunk)) {
                $field = "CAST($root.id as STRING)";
            } else {
                if (null === $siteAlias) {
                    $unitAlias = $this->join($queryBuilder, $queryNameGenerator, $root, 'stratigraphicUnit');
                    $siteAlias = $this->join($queryBuilder, $queryNameGenerator, $unitAlias, 'site');
                }
                $field = "UPPER($siteAlias.code)";
                $chunk = strtoupper($chunk);
            }

            do {
                $name = $queryNameGenerator->generateParameterName('site_id_search');
            } while (null !== $queryBuilder->getParameter($name));

            $queryBuilder->andWhere("$field LIKE :$name")->setParameter($name, '%'.$chunk);
        }
    }

    private function join(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $alias, string $association): string
    {
        $path = $alias.'.'.$association;
        foreach ($queryBuilder->getDQLPart('join') as $joins) {
            foreach ($joins as $join) {
                if ($path === $join->getJoin() && 'LEFT' === strtoupper($join->getJoinType()) && null === $join->getCondition()) {
                    return $join->getAlias();
                }
            }
        }

        do {
            $joinAlias = $queryNameGenerator->generateJoinAlias($association);
        } while (in_array($joinAlias, $queryBuilder->getAllAliases(), true));

        $queryBuilder->leftJoin($path, $joinAlias);

        return $joinAlias;
    }
}