<?php

namespace App\Tests\Unit\Service\CollectionVoter\Voter;

use App\Entity\Auth\User;
use App\Entity\Data\ArchaeologicalSite;
use App\Entity\Data\Pottery;
use App\Entity\Data\StratigraphicUnit;
use App\Security\RoleProviderInterface;
use App\Security\Utils\SitePrivilegeManager;
use App\Service\CollectionVoter\Voter\Data\PotteryCollectionVoter;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManagerInterface;

#[AllowMockObjectsWithoutExpectations]
class PotteryCollectionVoterTest extends TestCase
{
    private AccessDecisionManagerInterface $accessDecisionManager;
    private SitePrivilegeManager $sitePrivilegeManager;
    private PotteryCollectionVoter $voter;

    protected function setUp(): void
    {
        $this->accessDecisionManager = $this->createMock(AccessDecisionManagerInterface::class);
        $roleProvider = $this->createMock(RoleProviderInterface::class);
        $this->sitePrivilegeManager = $this->createMock(SitePrivilegeManager::class);
        $security = $this->createMock(Security::class);
        $entityManager = $this->createMock(EntityManagerInterface::class);

        $this->voter = new PotteryCollectionVoter(
            $this->accessDecisionManager,
            $roleProvider,
            $this->sitePrivilegeManager,
            $security,
            $entityManager,
        );
    }

    public function testVoteOnWholeCollectionWithCeramicSpecialistRole(): void
    {
        $token = $this->createMock(TokenInterface::class);
        $this->accessDecisionManager->expects($this->once())
            ->method('decide')
            ->with($token, ['ROLE_CERAMIC_SPECIALIST'])
            ->willReturn(true);

        $this->assertTrue($this->voter->vote(['resource_class' => Pottery::class], $token));
    }

    public function testVoteOnSubCollectionWithCeramicSpecialistAndSitePrivileges(): void
    {
        $token = $this->createMock(TokenInterface::class);
        $user = new User();
        $token->method('getUser')->willReturn($user);

        $site = new ArchaeologicalSite();
        $stratigraphicUnit = new StratigraphicUnit();
        $stratigraphicUnit->setSite($site);

        $this->accessDecisionManager->expects($this->once())
            ->method('decide')
            ->with($token, ['ROLE_CERAMIC_SPECIALIST'])
            ->willReturn(true);

        $this->sitePrivilegeManager->expects($this->once())
            ->method('hasSitePrivileges')
            ->with($user, $site)
            ->willReturn(true);

        $reflection = new \ReflectionClass($this->voter);
        $method = $reflection->getMethod('voteOnSubCollection');

        $this->assertTrue($method->invoke($this->voter, $stratigraphicUnit, $token));
    }

    public function testVoteOnSubCollectionWithoutCeramicSpecialistReturnsFalse(): void
    {
        $token = $this->createMock(TokenInterface::class);
        $user = new User();
        $token->method('getUser')->willReturn($user);

        $site = new ArchaeologicalSite();
        $stratigraphicUnit = new StratigraphicUnit();
        $stratigraphicUnit->setSite($site);

        $this->accessDecisionManager->expects($this->once())
            ->method('decide')
            ->with($token, ['ROLE_CERAMIC_SPECIALIST'])
            ->willReturn(false);

        $reflection = new \ReflectionClass($this->voter);
        $method = $reflection->getMethod('voteOnSubCollection');

        $this->assertFalse($method->invoke($this->voter, $stratigraphicUnit, $token));
    }
}
