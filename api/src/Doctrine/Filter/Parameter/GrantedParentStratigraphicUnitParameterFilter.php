<?php

namespace App\Doctrine\Filter\Parameter;

use ApiPlatform\Doctrine\Orm\Filter\FilterInterface;
use ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use ApiPlatform\Metadata\BackwardCompatibleFilterDescriptionTrait;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\Metadata\Parameter;
use ApiPlatform\State\ParameterNotFound;
use App\Entity\Data\Botany\Charcoal;
use App\Entity\Data\Botany\Seed;
use App\Entity\Data\Individual;
use App\Entity\Data\Pottery;
use App\Entity\Data\Zoo\Bone;
use App\Entity\Data\Zoo\Tooth;
use Doctrine\ORM\QueryBuilder;
use Symfony\Bundle\SecurityBundle\Security;

final class GrantedParentStratigraphicUnitParameterFilter implements FilterInterface
{
    use BackwardCompatibleFilterDescriptionTrait;

    public function __construct(private readonly Security $security)
    {
    }

    public function apply(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, ?Operation $operation = null, array $context = []): void
    {
        $parameter = $context['parameter'] ?? null;
        if (!$parameter instanceof Parameter || 'stratigraphicUnit' !== $parameter->getProperty() || !in_array($resourceClass, [
            Bone::class,
            Charcoal::class,
            Individual::class,
            Pottery::class,
            Seed::class,
            Tooth::class,
        ])) {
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

        $suAlias = $queryNameGenerator->generateJoinAlias('stratigraphicUnit');
        $siteAlias = $queryNameGenerator->generateJoinAlias('site');
        $privilegeAlias = $queryNameGenerator->generateJoinAlias('privilege');
        $userParameterName = $queryNameGenerator->generateParameterName('user');

        $queryBuilder
            ->innerJoin("$rootAlias.stratigraphicUnit", $suAlias)
            ->innerJoin("$suAlias.site", $siteAlias)
            ->innerJoin("$siteAlias.userPrivileges", $privilegeAlias)
            ->andWhere($queryBuilder->expr()->eq("$privilegeAlias.user", ":$userParameterName"))
            ->setParameter($userParameterName, $user->getId());
    }
}
