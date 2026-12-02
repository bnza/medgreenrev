<?php

namespace App\Tests\Unit\Service\CollectionVoter\Voter;

use App\Entity\Vocabulary\Botany\Taxonomy;
use App\Security\RoleProviderInterface;
use App\Security\Utils\SitePrivilegeManager;
use App\Service\CollectionVoter\Voter\Vocabulary\Botany\TaxonomyCollectionVoter;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManagerInterface;

#[AllowMockObjectsWithoutExpectations]
class TaxonomyCollectionVoterTest extends TestCase
{
    private AccessDecisionManagerInterface $accessDecisionManager;
    private TaxonomyCollectionVoter $voter;

    protected function setUp(): void
    {
        $this->accessDecisionManager = $this->createMock(AccessDecisionManagerInterface::class);
        $roleProvider = $this->createMock(RoleProviderInterface::class);
        $sitePrivilegeManager = $this->createMock(SitePrivilegeManager::class);
        $security = $this->createMock(Security::class);
        $entityManager = $this->createMock(EntityManagerInterface::class);

        $this->voter = new TaxonomyCollectionVoter(
            $this->accessDecisionManager,
            $roleProvider,
            $sitePrivilegeManager,
            $security,
            $entityManager,
        );
    }

    public function testVoteOnWholeCollectionWithArchaeobotanistAndEditorRoles(): void
    {
        $token = $this->createMock(TokenInterface::class);

        $this->accessDecisionManager->expects($this->exactly(2))
            ->method('decide')
            ->willReturnMap([
                [$token, ['ROLE_ARCHAEOBOTANIST'], null, true],
                [$token, ['ROLE_EDITOR'], null, true],
            ]);

        $this->assertTrue($this->voter->vote(['resource_class' => Taxonomy::class], $token));
    }

    public function testVoteOnWholeCollectionMissingEditorRoleReturnsFalse(): void
    {
        $token = $this->createMock(TokenInterface::class);

        $this->accessDecisionManager->expects($this->exactly(2))
            ->method('decide')
            ->willReturnMap([
                [$token, ['ROLE_ARCHAEOBOTANIST'], null, true],
                [$token, ['ROLE_EDITOR'], null, false],
            ]);

        $this->assertFalse($this->voter->vote(['resource_class' => Taxonomy::class], $token));
    }

    public function testVoteOnWholeCollectionMissingArchaeobotanistRoleReturnsFalse(): void
    {
        $token = $this->createMock(TokenInterface::class);

        $this->accessDecisionManager->expects($this->once())
            ->method('decide')
            ->with($token, ['ROLE_ARCHAEOBOTANIST'])
            ->willReturn(false);

        $this->assertFalse($this->voter->vote(['resource_class' => Taxonomy::class], $token));
    }

    public function testVoteOnSubCollectionReturnsFalse(): void
    {
        $token = $this->createMock(TokenInterface::class);
        $reflection = new \ReflectionClass($this->voter);
        $method = $reflection->getMethod('voteOnSubCollection');

        $this->assertFalse($method->invoke($this->voter, new \stdClass(), $token));
    }
}
