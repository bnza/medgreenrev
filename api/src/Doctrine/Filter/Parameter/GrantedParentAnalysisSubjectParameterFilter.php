<?php

namespace App\Doctrine\Filter\Parameter;

use ApiPlatform\Doctrine\Orm\Filter\FilterInterface;
use ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use ApiPlatform\Metadata\BackwardCompatibleFilterDescriptionTrait;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\Metadata\Parameter;
use ApiPlatform\State\ParameterNotFound;
use App\Entity\Data\Join\Analysis\AnalysisBotanyCharcoal;
use App\Entity\Data\Join\Analysis\AnalysisBotanySeed;
use Doctrine\ORM\QueryBuilder;
use Symfony\Bundle\SecurityBundle\Security;

final class GrantedParentAnalysisSubjectParameterFilter implements FilterInterface
{
    use BackwardCompatibleFilterDescriptionTrait;

    public function __construct(private readonly Security $security)
    {
    }

    public function apply(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, ?Operation $operation = null, array $context = []): void
    {
        $parameter = $context['parameter'] ?? null;
        if (!$parameter instanceof Parameter || 'granted' !== $parameter->getKey() || !in_array($resourceClass, [AnalysisBotanyCharcoal::class, AnalysisBotanySeed::class], true)) {
            return;
        }

        $value = $parameter->getValue();
        if ($value instanceof ParameterNotFound || empty($value) || false === filter_var($value, FILTER_VALIDATE_BOOLEAN)) {
            return;
        }

        $rootAlias = $queryBuilder->getRootAliases()[0];
        if (!$this->security->isGranted('IS_AUTHENTICATED_FULLY')) {
            $queryBuilder->andWhere($queryBuilder->expr()->isNull("$rootAlias.id"));

            return;
        }

        if ($this->security->isGranted('ROLE_ADMIN')) {
            return;
        }

        $user = $this->security->getUser();
        if (!$user) {
            $queryBuilder->andWhere($queryBuilder->expr()->isNull("$rootAlias.id"));

            return;
        }

        $subjectAlias = $queryNameGenerator->generateJoinAlias('subject');
        $stratigraphicUnitAlias = $queryNameGenerator->generateJoinAlias('stratigraphicUnit');
        $siteAlias = $queryNameGenerator->generateJoinAlias('site');
        $privilegeAlias = $queryNameGenerator->generateJoinAlias('privilege');
        $userParameterName = $queryNameGenerator->generateParameterName('user');

        $queryBuilder
            ->innerJoin("$rootAlias.subject", $subjectAlias)
            ->innerJoin("$subjectAlias.stratigraphicUnit", $stratigraphicUnitAlias)
            ->innerJoin("$stratigraphicUnitAlias.site", $siteAlias)
            ->innerJoin("$siteAlias.userPrivileges", $privilegeAlias)
            ->andWhere($queryBuilder->expr()->eq("$privilegeAlias.user", ":$userParameterName"))
            ->setParameter($userParameterName, $user->getId());
    }
}
