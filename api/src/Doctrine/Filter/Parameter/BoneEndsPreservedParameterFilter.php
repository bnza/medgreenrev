<?php

namespace App\Doctrine\Filter\Parameter;

use ApiPlatform\Doctrine\Orm\Filter\FilterInterface;
use ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use ApiPlatform\Metadata\BackwardCompatibleFilterDescriptionTrait;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\Metadata\Parameter;
use ApiPlatform\State\ParameterNotFound;
use App\Entity\Data\Zoo\Bone;
use Doctrine\ORM\QueryBuilder;

final class BoneEndsPreservedParameterFilter implements FilterInterface
{
    use BackwardCompatibleFilterDescriptionTrait;

    public function apply(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, ?Operation $operation = null, array $context = []): void
    {
        $parameter = $context['parameter'] ?? null;
        if (!$parameter instanceof Parameter || Bone::class !== $resourceClass || 'endsPreserved' !== $parameter->getProperty()) {
            return;
        }

        $value = $parameter->getValue();
        if (null === $value || $value instanceof ParameterNotFound) {
            return;
        }

        $expression = sprintf('IDENTITY(%s.endsPreserved)', $queryBuilder->getRootAliases()[0]);
        if (is_array($value) && !array_is_list($value)) {
            foreach (['and', 'any'] as $strategy) {
                $mask = $value[$strategy] ?? null;
                if (!$this->isInteger($mask) || (int) $mask <= 0) {
                    continue;
                }

                $name = $queryNameGenerator->generateParameterName('endsPreserved_'.$strategy);
                $condition = 'and' === $strategy
                    ? sprintf('BIT_AND(%s, :%s) = :%s', $expression, $name, $name)
                    : sprintf('BIT_AND(%s, :%s) > 0', $expression, $name);
                $queryBuilder->andWhere($condition)->setParameter($name, (int) $mask);
            }

            return;
        }

        $values = is_array($value) ? array_values(array_filter($value, $this->isInteger(...))) : [$value];
        if ([] === $values || !$this->isInteger($values[0])) {
            return;
        }

        $name = $queryNameGenerator->generateParameterName('endsPreserved');
        $queryBuilder
            ->andWhere(sprintf(is_array($value) ? '%s IN (:%s)' : '%s = :%s', $expression, $name))
            ->setParameter($name, is_array($value) ? $values : $values[0]);
    }

    private function isInteger(mixed $value): bool
    {
        return is_int($value) || (is_string($value) && 1 === preg_match('/^[+-]?\d+$/D', $value));
    }
}