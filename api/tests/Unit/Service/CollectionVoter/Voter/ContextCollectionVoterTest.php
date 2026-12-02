<?php

namespace App\Tests\Unit\Service\CollectionVoter\Voter;

use App\Entity\Auth\User;
use App\Entity\Data\ArchaeologicalSite;
use App\Entity\Data\Context;
use App\Security\RoleProviderInterface;
use App\Security\Utils\SitePrivilegeManager;
use App\Service\CollectionVoter\Voter\Data\ContextCollectionVoter;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManagerInterface;

#[AllowMockObjectsWithoutExpectations]
class ContextCollectionVoterTest extends TestCase
{
    private AccessDecisionManagerInterface $accessDecisionManager;
    private SitePrivilegeManager $sitePrivilegeManager;
    private ContextCollectionVoter $voter;

    protected function setUp(): void
    {
        $this->accessDecisionManager = $this->createMock(AccessDecisionManagerInterface::class);
        $roleProvider = $this->createMock(RoleProviderInterface::class);
        $this->sitePrivilegeManager = $this->createMock(SitePrivilegeManager::class);
        $security = $this->createMock(Security::class);
        $entityManager = $this->createMock(EntityManagerInterface::class);

        $this->voter = new ContextCollectionVoter(
            $this->accessDecisionManager,
            $roleProvider,
            $this->sitePrivilegeManager,
            $security,
            $entityManager,
        );
    }

    public function testVoteOnWholeCollectionWithAuthenticatedUser(): void
    {
        $token = $this->createMock(TokenInterface::class);
        $this->accessDecisionManager->expects($this->once())
            ->method('decide')
            ->with($token, ['IS_AUTHENTICATED_FULLY'])
            ->willReturn(true);

        $this->assertTrue($this->voter->vote(['resource_class' => Context::class], $token));
    }

    public function testVoteOnSubCollectionWithSitePrivileges(): void
    {
        $token = $this->createMock(TokenInterface::class);
        $user = new User();
        $token->method('getUser')->willReturn($user);
        $site = new ArchaeologicalSite();

        $this->sitePrivilegeManager->expects($this->once())
            ->method('hasSitePrivileges')
            ->with($user, $site)
            ->willReturn(true);

        $reflection = new \ReflectionClass($this->voter);
        $method = $reflection->getMethod('voteOnSubCollection');

        $this->assertTrue($method->invoke($this->voter, $site, $token));
    }

    public function testVoteOnSubCollectionWithoutSitePrivileges(): void
    {
        $token = $this->createMock(TokenInterface::class);
        $user = new User();
        $token->method('getUser')->willReturn($user);
        $site = new ArchaeologicalSite();

        $this->sitePrivilegeManager->expects($this->once())
            ->method('hasSitePrivileges')
            ->with($user, $site)
            ->willReturn(false);

        $reflection = new \ReflectionClass($this->voter);
        $method = $reflection->getMethod('voteOnSubCollection');

        $this->assertFalse($method->invoke($this->voter, $site, $token));
    }
}
