<?php

namespace App\Tests\Unit\Service;

use App\Entity\Data\ArchaeologicalSite;
use App\Security\RoleProviderInterface;
use App\Security\Utils\SitePrivilegeManager;
use App\Service\AclDataMerger;
use App\Service\CollectionVoter\CollectionVoter;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManagerInterface;

#[AllowMockObjectsWithoutExpectations]
class AclDataMergerTest extends TestCase
{
    private Security $security;
    private AccessDecisionManagerInterface $accessDecisionManager;
    private RoleProviderInterface $roleProvider;
    private SitePrivilegeManager $sitePrivilegeManager;
    private EntityManagerInterface $entityManager;
    private LoggerInterface $logger;
    private CollectionVoter $collectionVoter;
    private AclDataMerger $merger;

    protected function setUp(): void
    {
        $this->security = $this->createMock(Security::class);
        $this->accessDecisionManager = $this->createMock(AccessDecisionManagerInterface::class);
        $this->roleProvider = $this->createStub(RoleProviderInterface::class);
        $this->sitePrivilegeManager = $this->createStub(SitePrivilegeManager::class);
        $this->entityManager = $this->createStub(EntityManagerInterface::class);
        $this->logger = $this->createStub(LoggerInterface::class);

        $this->collectionVoter = new CollectionVoter(
            $this->accessDecisionManager,
            $this->roleProvider,
            $this->sitePrivilegeManager,
            $this->security,
            $this->entityManager,
            $this->logger,
        );

        $this->merger = new AclDataMerger($this->security, $this->collectionVoter);
    }

    #[DataProvider('aclContextDataProvider')]
    public function testHasAclContext(array $context, bool $expected): void
    {
        $this->assertSame($expected, $this->merger->hasAclContext($context));
    }

    public static function aclContextDataProvider(): array
    {
        return [
            'empty context' => [[], false],
            'non-array groups' => [['groups' => 'string_group'], false],
            'groups without acl' => [['groups' => ['read:item', 'write:item']], false],
            'groups with acl' => [['groups' => ['read:item', 'item:acl:read']], true],
            'multiple groups with one acl' => [['groups' => ['public', 'auth:acl:v1', 'admin']], true],
        ];
    }

    public function testMergeItem(): void
    {
        $object = new \stdClass();
        $this->security->expects($this->exactly(3))
            ->method('isGranted')
            ->willReturnMap([
                ['read', $object, true],
                ['update', $object, false],
                ['delete', $object, true],
            ]);

        $normalized = ['id' => 1, 'name' => 'Sample'];
        $result = $this->merger->mergeItem($normalized, $object);

        $this->assertSame([
            'id' => 1,
            'name' => 'Sample',
            '_acl' => [
                'canRead' => true,
                'canUpdate' => false,
                'canDelete' => true,
            ],
        ], $result);
    }

    public function testMergeCollection(): void
    {
        $token = $this->createMock(TokenInterface::class);
        $this->security->method('getToken')->willReturn($token);
        $this->accessDecisionManager->method('decide')
            ->with($token, ['ROLE_ADMIN'])
            ->willReturn(true);

        $context = ['resource_class' => ArchaeologicalSite::class];
        $normalized = ['totalItems' => 10, 'member' => []];
        $result = $this->merger->mergeCollection($normalized, $context);

        $this->assertSame([
            'totalItems' => 10,
            'member' => [],
            '_acl' => [
                'canCreate' => true,
            ],
        ], $result);
    }

    public function testMergeCollectionPreservesExistingAcl(): void
    {
        $this->security->method('getToken')->willReturn(null);

        $context = ['resource_class' => ArchaeologicalSite::class];
        $normalized = [
            'totalItems' => 10,
            'member' => [],
            '_acl' => ['customFlag' => 'preserved'],
        ];
        $result = $this->merger->mergeCollection($normalized, $context);

        $this->assertSame([
            'totalItems' => 10,
            'member' => [],
            '_acl' => [
                'customFlag' => 'preserved',
                'canCreate' => false,
            ],
        ], $result);
    }
}
