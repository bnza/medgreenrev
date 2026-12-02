<?php

namespace App\Tests\Unit\Service\CollectionVoter\Voter;

use App\Entity\Auth\User;
use App\Entity\Data\Analysis;
use App\Security\RoleProviderInterface;
use App\Security\Utils\SitePrivilegeManager;
use App\Service\CollectionVoter\Voter\Data\AnalysisCollectionVoter;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManagerInterface;

#[AllowMockObjectsWithoutExpectations]
class AnalysisCollectionVoterTest extends TestCase
{
    private RoleProviderInterface $roleProvider;
    private AnalysisCollectionVoter $voter;

    protected function setUp(): void
    {
        $accessDecisionManager = $this->createMock(AccessDecisionManagerInterface::class);
        $this->roleProvider = $this->createMock(RoleProviderInterface::class);
        $sitePrivilegeManager = $this->createMock(SitePrivilegeManager::class);
        $security = $this->createMock(Security::class);
        $entityManager = $this->createMock(EntityManagerInterface::class);

        $this->voter = new AnalysisCollectionVoter(
            $accessDecisionManager,
            $this->roleProvider,
            $sitePrivilegeManager,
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

        $this->assertTrue($this->voter->vote(['resource_class' => Analysis::class], $token));
    }

    public function testVoteOnWholeCollectionWithoutSpecialistRole(): void
    {
        $user = new User();
        $token = $this->createMock(TokenInterface::class);
        $token->method('getUser')->willReturn($user);

        $this->roleProvider->expects($this->once())
            ->method('hasSpecialistRole')
            ->with($user)
            ->willReturn(false);

        $this->assertFalse($this->voter->vote(['resource_class' => Analysis::class], $token));
    }

    public function testVoteOnSubCollectionReturnsFalse(): void
    {
        $token = $this->createMock(TokenInterface::class);
        $reflection = new \ReflectionClass($this->voter);
        $method = $reflection->getMethod('voteOnSubCollection');

        $this->assertFalse($method->invoke($this->voter, new \stdClass(), $token));
    }
}
