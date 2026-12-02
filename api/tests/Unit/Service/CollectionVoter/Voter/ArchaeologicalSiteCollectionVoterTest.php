<?php

namespace App\Tests\Unit\Service\CollectionVoter\Voter;

use App\Entity\Data\ArchaeologicalSite;
use App\Security\RoleProviderInterface;
use App\Security\Utils\SitePrivilegeManager;
use App\Service\CollectionVoter\Voter\Data\ArchaeologicalSiteCollectionVoter;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManagerInterface;

#[AllowMockObjectsWithoutExpectations]
class ArchaeologicalSiteCollectionVoterTest extends TestCase
{
    private AccessDecisionManagerInterface $accessDecisionManager;
    private ArchaeologicalSiteCollectionVoter $voter;

    protected function setUp(): void
    {
        $this->accessDecisionManager = $this->createMock(AccessDecisionManagerInterface::class);
        $roleProvider = $this->createMock(RoleProviderInterface::class);
        $sitePrivilegeManager = $this->createMock(SitePrivilegeManager::class);
        $security = $this->createMock(Security::class);
        $entityManager = $this->createMock(EntityManagerInterface::class);

        $this->voter = new ArchaeologicalSiteCollectionVoter(
            $this->accessDecisionManager,
            $roleProvider,
            $sitePrivilegeManager,
            $security,
            $entityManager,
        );
    }

    public function testVoteOnWholeCollectionWithEditorRole(): void
    {
        $token = $this->createMock(TokenInterface::class);
        $this->accessDecisionManager->expects($this->once())
            ->method('decide')
            ->with($token, ['ROLE_EDITOR'])
            ->willReturn(true);

        $this->assertTrue($this->voter->vote(['resource_class' => ArchaeologicalSite::class], $token));
    }

    public function testVoteOnWholeCollectionWithoutEditorRole(): void
    {
        $token = $this->createMock(TokenInterface::class);
        $this->accessDecisionManager->expects($this->once())
            ->method('decide')
            ->with($token, ['ROLE_EDITOR'])
            ->willReturn(false);

        $this->assertFalse($this->voter->vote(['resource_class' => ArchaeologicalSite::class], $token));
    }

    public function testVoteOnSubCollectionReturnsFalse(): void
    {
        $token = $this->createMock(TokenInterface::class);
        $reflection = new \ReflectionClass($this->voter);
        $method = $reflection->getMethod('voteOnSubCollection');

        $this->assertFalse($method->invoke($this->voter, new \stdClass(), $token));
    }
}
