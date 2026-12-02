<?php

namespace App\Tests\Unit\Service\CollectionVoter;

use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Link;
use App\Entity\Data\ArchaeologicalSite;
use App\Security\RoleProviderInterface;
use App\Security\Utils\SitePrivilegeManager;
use App\Service\CollectionVoter\Voter\AbstractCollectionVoter;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManagerInterface;

readonly class ConcreteTestCollectionVoter extends AbstractCollectionVoter
{
    public function __construct(
        AccessDecisionManagerInterface $accessDecisionManager,
        RoleProviderInterface $roleProvider,
        SitePrivilegeManager $sitePrivilegeManager,
        Security $security,
        EntityManagerInterface $entityManager,
        public \stdClass $state,
    ) {
        parent::__construct(
            $accessDecisionManager,
            $roleProvider,
            $sitePrivilegeManager,
            $security,
            $entityManager,
        );
    }

    #[\Override]
    protected function voteOnSubCollection(object $parent, TokenInterface $token): bool
    {
        $this->state->lastParent = $parent;

        return $this->state->subCollectionResult ?? true;
    }

    #[\Override]
    protected function voteOnWholeCollection(string $context, TokenInterface $token): bool
    {
        $this->state->lastContext = $context;

        return $this->state->wholeCollectionResult ?? true;
    }
}

#[AllowMockObjectsWithoutExpectations]
class AbstractCollectionVoterTest extends TestCase
{
    private AccessDecisionManagerInterface $accessDecisionManager;
    private RoleProviderInterface $roleProvider;
    private SitePrivilegeManager $sitePrivilegeManager;
    private Security $security;
    private EntityManagerInterface $entityManager;
    private \stdClass $state;
    private ConcreteTestCollectionVoter $voter;

    protected function setUp(): void
    {
        $this->accessDecisionManager = $this->createMock(AccessDecisionManagerInterface::class);
        $this->roleProvider = $this->createMock(RoleProviderInterface::class);
        $this->sitePrivilegeManager = $this->createMock(SitePrivilegeManager::class);
        $this->security = $this->createMock(Security::class);
        $this->entityManager = $this->createMock(EntityManagerInterface::class);
        $this->state = new \stdClass();

        $this->voter = new ConcreteTestCollectionVoter(
            $this->accessDecisionManager,
            $this->roleProvider,
            $this->sitePrivilegeManager,
            $this->security,
            $this->entityManager,
            $this->state,
        );
    }

    public function testVoteOnWholeCollectionWhenNoOperation(): void
    {
        $token = $this->createMock(TokenInterface::class);
        $context = ['resource_class' => ArchaeologicalSite::class];

        $this->state->wholeCollectionResult = true;
        $result = $this->voter->vote($context, $token);

        $this->assertTrue($result);
        $this->assertSame(ArchaeologicalSite::class, $this->state->lastContext);
        $this->assertFalse(isset($this->state->lastParent));
    }

    public function testVoteOnWholeCollectionWhenOperationNotGetCollection(): void
    {
        $token = $this->createMock(TokenInterface::class);
        $context = [
            'resource_class' => ArchaeologicalSite::class,
            'operation' => new \stdClass(),
        ];

        $this->state->wholeCollectionResult = false;
        $result = $this->voter->vote($context, $token);

        $this->assertFalse($result);
        $this->assertSame(ArchaeologicalSite::class, $this->state->lastContext);
    }

    public function testVoteOnSubCollectionWhenParentExists(): void
    {
        $token = $this->createMock(TokenInterface::class);
        $parentSite = new ArchaeologicalSite();

        $link = new Link(fromClass: ArchaeologicalSite::class);
        $operation = new GetCollection(uriVariables: ['parentId' => $link]);

        $this->entityManager->expects($this->once())
            ->method('getReference')
            ->with(ArchaeologicalSite::class, '123')
            ->willReturn($parentSite);

        $context = [
            'resource_class' => ArchaeologicalSite::class,
            'operation' => $operation,
            'uri_variables' => ['parentId' => '123'],
        ];

        $this->state->subCollectionResult = true;
        $result = $this->voter->vote($context, $token);

        $this->assertTrue($result);
        $this->assertSame($parentSite, $this->state->lastParent);
    }

    public function testVoteOnWholeCollectionWhenParentIdNotInUriVariables(): void
    {
        $token = $this->createMock(TokenInterface::class);
        $link = new Link(fromClass: ArchaeologicalSite::class);
        $operation = new GetCollection(uriVariables: ['parentId' => $link]);

        $context = [
            'resource_class' => ArchaeologicalSite::class,
            'operation' => $operation,
            'uri_variables' => [],
        ];

        $this->state->wholeCollectionResult = true;
        $result = $this->voter->vote($context, $token);

        $this->assertTrue($result);
        $this->assertSame(ArchaeologicalSite::class, $this->state->lastContext);
    }
}
