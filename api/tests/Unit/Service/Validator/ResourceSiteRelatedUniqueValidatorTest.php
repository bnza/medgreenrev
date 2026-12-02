<?php

namespace App\Tests\Unit\Service\Validator;

use App\Entity\Data\ArchaeologicalSite;
use App\Entity\Data\Individual;
use App\Entity\Data\Pottery;
use App\Service\Validator\ResourceSiteRelatedUniqueValidator;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query;
use Doctrine\ORM\QueryBuilder;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;

#[AllowMockObjectsWithoutExpectations]
class ResourceSiteRelatedUniqueValidatorTest extends TestCase
{
    private EntityManagerInterface $entityManager;
    private ResourceSiteRelatedUniqueValidator $validator;

    protected function setUp(): void
    {
        $this->entityManager = $this->createMock(EntityManagerInterface::class);
        $this->validator = new ResourceSiteRelatedUniqueValidator($this->entityManager);
    }

    public function testSupportValidPotteryCriteria(): void
    {
        $this->assertTrue($this->validator->support(Pottery::class, [
            'inventory' => 'INV-001',
            'stratigraphicUnit' => 'su-uuid',
        ]));

        $this->assertTrue($this->validator->support(Pottery::class, [
            'inventory' => 'INV-001',
            'stratigraphicUnit' => 'su-uuid',
            'id' => 'pottery-uuid',
        ]));
    }

    public function testSupportValidIndividualCriteria(): void
    {
        $this->assertTrue($this->validator->support(Individual::class, [
            'identifier' => 'IND-001',
            'stratigraphicUnit' => 'su-uuid',
        ]));
    }

    public function testSupportThrowsOnUnsupportedResource(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Resource "App\Entity\Data\ArchaeologicalSite" is not supported');

        $this->validator->support(ArchaeologicalSite::class, ['code' => 'TEST']);
    }

    public function testSupportThrowsOnMissingOrInvalidCriteriaKeys(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('does not support criteria "inventory"');

        $this->validator->support(Pottery::class, ['inventory' => 'INV-001']);
    }

    public function testIsUniqueReturnsTrueWhenNullResult(): void
    {
        $query = $this->createMock(Query::class);
        $query->expects($this->once())
            ->method('getOneOrNullResult')
            ->willReturn(null);

        $qb = $this->createMock(QueryBuilder::class);
        $qb->method('select')->willReturnSelf();
        $qb->method('from')->willReturnSelf();
        $qb->method('join')->willReturnSelf();
        $qb->method('where')->willReturnSelf();
        $qb->method('andWhere')->willReturnSelf();
        $qb->method('setParameter')->willReturnSelf();
        $qb->method('getQuery')->willReturn($query);

        $this->entityManager->expects($this->once())
            ->method('createQueryBuilder')
            ->willReturn($qb);

        $this->assertTrue($this->validator->isUnique(Pottery::class, [
            'inventory' => 'INV-001',
            'stratigraphicUnit' => 'su-uuid',
        ]));
    }

    public function testIsUniqueReturnsFalseWhenRecordExists(): void
    {
        $query = $this->createMock(Query::class);
        $query->expects($this->once())
            ->method('getOneOrNullResult')
            ->willReturn(1);

        $qb = $this->createMock(QueryBuilder::class);
        $qb->method('select')->willReturnSelf();
        $qb->method('from')->willReturnSelf();
        $qb->method('join')->willReturnSelf();
        $qb->method('where')->willReturnSelf();
        $qb->method('andWhere')->willReturnSelf();
        $qb->method('setParameter')->willReturnSelf();
        $qb->method('getQuery')->willReturn($query);

        $this->entityManager->expects($this->once())
            ->method('createQueryBuilder')
            ->willReturn($qb);

        $this->assertFalse($this->validator->isUnique(Pottery::class, [
            'inventory' => 'INV-001',
            'stratigraphicUnit' => 'su-uuid',
            'id' => 'pottery-uuid',
        ]));
    }
}
