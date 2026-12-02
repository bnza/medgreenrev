<?php

namespace App\Tests\Unit\Service\CollectionVoter\Voter;

use App\Entity\Auth\User;
use App\Entity\Data\ArchaeologicalSite;
use App\Entity\Data\Botany\Charcoal;
use App\Entity\Data\Join\Analysis\AnalysisBotanyCharcoal;
use App\Entity\Data\StratigraphicUnit;
use App\Security\RoleProviderInterface;
use App\Security\Utils\SitePrivilegeManager;
use App\Service\CollectionVoter\Voter\Data\Join\Analysis\AnalysisBotanyCharcoalCollectionVoter;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManagerInterface;

#[AllowMockObjectsWithoutExpectations]
class AnalysisBotanyCharcoalCollectionVoterTest extends TestCase
{
    private AccessDecisionManagerInterface $accessDecisionManager;
    private RoleProviderInterface $roleProvider;
    private SitePrivilegeManager $sitePrivilegeManager;
    private AnalysisBotanyCharcoalCollectionVoter $voter;

    protected function setUp(): void
    {
        $this->accessDecisionManager = $this->createMock(AccessDecisionManagerInterface::class);
        $this->roleProvider = $this->createMock(RoleProviderInterface::class);
        $this->sitePrivilegeManager = $this->createMock(SitePrivilegeManager::class);
        $security = $this->createMock(Security::class);
        $entityManager = $this->createMock(EntityManagerInterface::class);

        $this->voter = new AnalysisBotanyCharcoalCollectionVoter(
            $this->accessDecisionManager,
            $this->roleProvider,
            $this->sitePrivilegeManager,
            $security,
            $entityManager,
        );
    }

    public function testVoteOnWholeCollectionWithSpecialistRole(): void
    {
        $user = new User();
        $token = $this->createMock(TokenInterface::class);
        $token->method('getUser')->willReturn($user);

        $this->roleProvider->expects($this->once())
            ->method('hasSpecialistRole')
            ->with($user)
            ->willReturn(true);

        $this->assertTrue($this->voter->vote(['resource_class' => AnalysisBotanyCharcoal::class], $token));
    }

    public function testVoteOnSubCollectionWithArchaeobotanistAndSitePrivileges(): void
    {
        $token = $this->createMock(TokenInterface::class);
        $user = new User();
        $token->method('getUser')->willReturn($user);

        $site = new ArchaeologicalSite();
        $stratigraphicUnit = new StratigraphicUnit();
        $stratigraphicUnit->setSite($site);
        $charcoal = new Charcoal();
        $charcoal->setStratigraphicUnit($stratigraphicUnit);

        $this->accessDecisionManager->expects($this->once())
            ->method('decide')
            ->with($token, ['ROLE_ARCHAEOBOTANIST'])
            ->willReturn(true);

        $this->sitePrivilegeManager->expects($this->once())
            ->method('hasSitePrivileges')
            ->with($user, $site)
            ->willReturn(true);

        $reflection = new \ReflectionClass($this->voter);
        $method = $reflection->getMethod('voteOnSubCollection');

        $this->assertTrue($method->invoke($this->voter, $charcoal, $token));
    }

    public function testVoteOnSubCollectionWithMaterialAnalystAndSitePrivileges(): void
    {
        $token = $this->createMock(TokenInterface::class);
        $user = new User();
        $token->method('getUser')->willReturn($user);

        $site = new ArchaeologicalSite();
        $stratigraphicUnit = new StratigraphicUnit();
        $stratigraphicUnit->setSite($site);
        $charcoal = new Charcoal();
        $charcoal->setStratigraphicUnit($stratigraphicUnit);

        $this->accessDecisionManager->expects($this->exactly(2))
            ->method('decide')
            ->willReturnMap([
                [$token, ['ROLE_ARCHAEOBOTANIST'], null, false],
                [$token, ['ROLE_MATERIAL_ANALYST'], null, true],
            ]);

        $this->sitePrivilegeManager->expects($this->once())
            ->method('hasSitePrivileges')
            ->with($user, $site)
            ->willReturn(true);

        $reflection = new \ReflectionClass($this->voter);
        $method = $reflection->getMethod('voteOnSubCollection');

        $this->assertTrue($method->invoke($this->voter, $charcoal, $token));
    }

    public function testVoteOnSubCollectionWithoutMatchingRoleReturnsFalse(): void
    {
        $token = $this->createMock(TokenInterface::class);
        $user = new User();
        $token->method('getUser')->willReturn($user);

        $site = new ArchaeologicalSite();
        $stratigraphicUnit = new StratigraphicUnit();
        $stratigraphicUnit->setSite($site);
        $charcoal = new Charcoal();
        $charcoal->setStratigraphicUnit($stratigraphicUnit);

        $this->accessDecisionManager->expects($this->exactly(2))
            ->method('decide')
            ->willReturnMap([
                [$token, ['ROLE_ARCHAEOBOTANIST'], null, false],
                [$token, ['ROLE_MATERIAL_ANALYST'], null, false],
            ]);

        $reflection = new \ReflectionClass($this->voter);
        $method = $reflection->getMethod('voteOnSubCollection');

        $this->assertFalse($method->invoke($this->voter, $charcoal, $token));
    }
}
