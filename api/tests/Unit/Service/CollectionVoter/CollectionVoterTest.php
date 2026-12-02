<?php

namespace App\Tests\Unit\Service\CollectionVoter;

use App\Entity\Data\ArchaeologicalSite;
use App\Security\RoleProviderInterface;
use App\Security\Utils\SitePrivilegeManager;
use App\Service\CollectionVoter\CollectionVoter;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManagerInterface;

#[AllowMockObjectsWithoutExpectations]
class CollectionVoterTest extends TestCase
{
    private AccessDecisionManagerInterface $accessDecisionManager;
    private RoleProviderInterface $roleProvider;
    private SitePrivilegeManager $sitePrivilegeManager;
    private Security $security;
    private EntityManagerInterface $entityManager;
    private LoggerInterface $logger;
    private CollectionVoter $collectionVoter;

    protected function setUp(): void
    {
        $this->accessDecisionManager = $this->createMock(AccessDecisionManagerInterface::class);
        $this->roleProvider = $this->createStub(RoleProviderInterface::class);
        $this->sitePrivilegeManager = $this->createStub(SitePrivilegeManager::class);
        $this->security = $this->createMock(Security::class);
        $this->entityManager = $this->createStub(EntityManagerInterface::class);
        $this->logger = $this->createMock(LoggerInterface::class);

        $this->collectionVoter = new CollectionVoter(
            $this->accessDecisionManager,
            $this->roleProvider,
            $this->sitePrivilegeManager,
            $this->security,
            $this->entityManager,
            $this->logger,
        );
    }

    public function testVoteReturnsFalseWhenResourceClassNotSet(): void
    {
        $this->logger->expects($this->once())
            ->method('warning')
            ->with('Unknown resource class');

        $this->assertFalse($this->collectionVoter->vote([]));
    }

    public function testVoteReturnsFalseWhenNoToken(): void
    {
        $this->security->expects($this->once())
            ->method('getToken')
            ->willReturn(null);

        $this->assertFalse($this->collectionVoter->vote(['resource_class' => ArchaeologicalSite::class]));
    }

    public function testVoteReturnsTrueForAdminUser(): void
    {
        $token = $this->createMock(TokenInterface::class);
        $this->security->expects($this->once())
            ->method('getToken')
            ->willReturn($token);

        $this->accessDecisionManager->expects($this->once())
            ->method('decide')
            ->with($token, ['ROLE_ADMIN'])
            ->willReturn(true);

        $this->assertTrue($this->collectionVoter->vote(['resource_class' => ArchaeologicalSite::class]));
    }

    public function testVoteDelegatesToSpecificVoterWhenNotAdmin(): void
    {
        $token = $this->createMock(TokenInterface::class);
        $this->security->expects($this->once())
            ->method('getToken')
            ->willReturn($token);

        $this->accessDecisionManager->expects($this->exactly(2))
            ->method('decide')
            ->willReturnMap([
                [$token, ['ROLE_ADMIN'], null, false],
                [$token, ['ROLE_EDITOR'], null, true],
            ]);

        $context = ['resource_class' => ArchaeologicalSite::class];
        $this->assertTrue($this->collectionVoter->vote($context));
    }

    public function testVoteHandlesUnexistentVoterClass(): void
    {
        $token = $this->createMock(TokenInterface::class);
        $this->security->expects($this->once())
            ->method('getToken')
            ->willReturn($token);

        $this->accessDecisionManager->expects($this->once())
            ->method('decide')
            ->with($token, ['ROLE_ADMIN'])
            ->willReturn(false);

        $this->logger->expects($this->once())
            ->method('warning')
            ->with($this->stringContains('Unexistent voter class'));

        $this->assertFalse($this->collectionVoter->vote(['resource_class' => 'App\\Entity\\NonExistentResource']));
    }
}
