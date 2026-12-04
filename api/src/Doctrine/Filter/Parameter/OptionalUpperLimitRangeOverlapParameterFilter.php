<?php

namespace App\Doctrine\Filter\Parameter;

use ApiPlatform\Doctrine\Orm\Filter\FilterInterface;
use ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use ApiPlatform\Metadata\BackwardCompatibleFilterDescriptionTrait;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\Metadata\Parameter;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\QueryBuilder;

/**
 * Filters integer intervals for overlap with a requested value or range.
 *
 * The current parameter's filter context supplies the lower and upper fields; a null upper value
 * is treated as equal to the lower value. Scalar/list values and comparison
 * operators are interpreted as overlap queries, not comparisons against a single field.
 */
final class OptionalUpperLimitRangeOverlapParameterFilter implements FilterInterface
{
    use BackwardCompatibleFilterDescriptionTrait;

    public function apply(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, ?Operation $operation = null, array $context = []): void
    {
        $parameter = $context['parameter'] ?? null;
        $rootAlias = $queryBuilder->getRootAliases()[0] ?? null;
        if (!$parameter instanceof Parameter || null === $rootAlias) {
            return;
        }

        $filterContext = $parameter->getFilterContext();
        $lowerProperty = is_array($filterContext) ? ($filterContext['lowerProperty'] ?? null) : null;
        $upperProperty = is_array($filterContext) ? ($filterContext['upperProperty'] ?? null) : null;
        if (!is_string($lowerProperty) || !is_string($upperProperty)) {
            return;
        }

        $metadata = $queryBuilder->getEntityManager()->getClassMetadata($resourceClass);
        foreach ([$lowerProperty, $upperProperty] as $property) {
            if (!$metadata->hasField($property) || !in_array($metadata->getTypeOfField($property), ['smallint', 'integer', 'bigint'], true)) {
                return;
            }
        }

        $lower = sprintf('%s.%s', $rootAlias, $lowerProperty);
        $upper = sprintf('COALESCE(%s.%s, %s)', $rootAlias, $upperProperty, $lower);
        $value = $parameter->getValue();
        if (is_array($value) && array_is_list($value)) {
            $conditions = [];
            foreach ($value as $operand) {
                if (null === ($number = $this->integerValue($operand))) {
                    continue;
                }

                $name = $this->bindInteger($queryBuilder, $queryNameGenerator, $lowerProperty, 'exact', $number);
                $comparison = sprintf('CAST(:%s AS integer)', $name);
                $conditions[] = $queryBuilder->expr()->andX("$lower <= $comparison", "$upper >= $comparison");
            }
            if ([] !== $conditions) {
                $queryBuilder->andWhere($queryBuilder->expr()->orX(...$conditions));
            }

            return;
        }

        $operators = is_array($value) ? $value : ['exact' => $value];

        foreach ($operators as $operator => $operand) {
            if (!is_string($operator) || !in_array($operator, ['exact', 'gt', 'gte', 'lt', 'lte', 'between'], true)) {
                continue;
            }

            if ('between' === $operator) {
                if (!is_string($operand)) {
                    continue;
                }

                $bounds = explode('..', $operand);
                if (2 !== count($bounds) || null === ($start = $this->integerValue($bounds[0])) || null === ($end = $this->integerValue($bounds[1]))) {
                    continue;
                }

                $startName = $this->bindInteger($queryBuilder, $queryNameGenerator, $lowerProperty, 'between_start', $start);
                $endName = $this->bindInteger($queryBuilder, $queryNameGenerator, $lowerProperty, 'between_end', $end);
                $queryBuilder
                    ->andWhere(sprintf('%s <= CAST(:%s AS integer)', $lower, $endName))
                    ->andWhere(sprintf('%s >= CAST(:%s AS integer)', $upper, $startName));

                continue;
            }

            $number = $this->integerValue($operand);
            if (null === $number) {
                continue;
            }

            $name = $this->bindInteger($queryBuilder, $queryNameGenerator, $lowerProperty, $operator, $number);
            $comparison = sprintf('CAST(:%s AS integer)', $name);
            switch ($operator) {
                case 'exact':
                    $queryBuilder->andWhere(sprintf('%s <= %s', $lower, $comparison))
                        ->andWhere(sprintf('%s >= %s', $upper, $comparison));
                    break;
                case 'gt':
                    $queryBuilder->andWhere(sprintf('%s > %s', $upper, $comparison));
                    break;
                case 'gte':
                    $queryBuilder->andWhere(sprintf('%s >= %s', $upper, $comparison));
                    break;
                case 'lt':
                    $queryBuilder->andWhere(sprintf('%s < %s', $lower, $comparison));
                    break;
                case 'lte':
                    $queryBuilder->andWhere(sprintf('%s <= %s', $lower, $comparison));
                    break;
            }
        }
    }

    private function integerValue(mixed $value): ?int
    {
        if (!is_int($value) && (!is_string($value) || 1 !== preg_match('/^[+-]?\d+$/D', $value))) {
            return null;
        }

        $value = (string) $value;
        $negative = str_starts_with($value, '-');
        $digits = ltrim(ltrim($value, '+-'), '0');
        if ('' === $digits) {
            return 0;
        }

        $limit = $negative ? '2147483648' : '2147483647';
        if (strlen($digits) > strlen($limit) || (strlen($digits) === strlen($limit) && strcmp($digits, $limit) > 0)) {
            return null;
        }

        return (int) (($negative ? '-' : '').$digits);
    }

    private function bindInteger(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $lowerProperty, string $operator, int $value): string
    {
        do {
            $name = $queryNameGenerator->generateParameterName($lowerProperty.'_'.$operator);
        } while (null !== $queryBuilder->getParameter($name));

        $queryBuilder->setParameter($name, $value, Types::INTEGER);

        return $name;
    }
}
