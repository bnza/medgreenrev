<?php

namespace App\Tests\Unit\Service\Validator;

use App\Entity\Auth\User;
use App\Entity\Data\ArchaeologicalSite;
use App\Entity\Data\Context;
use App\Service\Validator\ResourceUniqueValidator;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query;
use Doctrine\ORM\QueryBuilder;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;

#[AllowMockObjectsWithoutExpectations]
class ResourceUniqueValidatorTest extends TestCase
{
    private EntityManagerInterface $entityManager;
    private ResourceUniqueValidator $validator;

    protected function setUp(): void
    {
        $this->entityManager = $this->createMock(EntityManagerInterface::class);
        $this->validator = new ResourceUniqueValidator($this->entityManager);
    }

    public function testSupportValidSingleField(): void
    {
        $this->assertTrue($this->validator->support(ArchaeologicalSite::class, ['code']));
        $this->assertTrue($this->validator->support(ArchaeologicalSite::class, ['name']));
        $this->assertTrue($this->validator->support(User::class, ['email']));
    }

    public function testSupportValidMultiField(): void
    {
        $this->assertTrue($this->validator->support(Context::class, ['site', 'name']));
    }

    public function testSupportThrowsOnUnsupportedResource(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Resource "NonExistentClass" is not supported.');

        $this->validator->support('NonExistentClass', ['code']);
    }

    public function testSupportThrowsOnUnsupportedCriteria(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Resource "App\Entity\Auth\User" does not support criteria "username".');

        $this->validator->support(User::class, ['username']);
    }

    public function testIsUniqueReturnsTrueWhenNoRecordsFound(): void
    {
        $query = $this->createMock(Query::class);
        $query->expects($this->once())
            ->method('getResult')
            ->willReturn([]);

        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects($this->once())->method('select')->with('r')->willReturnSelf();
        $qb->expects($this->once())->method('from')->with(User::class, 'r')->willReturnSelf();
        $qb->expects($this->once())->method('andWhere')->with('r.email = :email')->willReturnSelf();
        $qb->expects($this->once())->method('setParameter')->with('email', 'test@example.com')->willReturnSelf();
        $qb->expects($this->once())->method('getQuery')->willReturn($query);

        $this->entityManager->expects($this->once())
            ->method('createQueryBuilder')
            ->willReturn($qb);

        $this->assertTrue($this->validator->isUnique(User::class, ['email' => 'test@example.com']));
    }

    public function testIsUniqueReturnsFalseWhenRecordsFound(): void
    {
        $query = $this->createMock(Query::class);
        $query->expects($this->once())
            ->method('getResult')
            ->willReturn([new User()]);

        $qb = $this->createMock(QueryBuilder::class);
        $qb->method('select')->willReturnSelf();
        $qb->method('from')->willReturnSelf();
        $qb->method('andWhere')->willReturnSelf();
        $qb->method('setParameter')->willReturnSelf();
        $qb->method('getQuery')->willReturn($query);

        $this->entityManager->expects($this->once())
            ->method('createQueryBuilder')
            ->willReturn($qb);

        $this->assertFalse($this->validator->isUnique(User::class, ['email' => 'test@example.com']));
    }
}
