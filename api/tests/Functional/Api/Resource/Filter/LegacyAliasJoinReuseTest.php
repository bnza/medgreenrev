<?php

namespace App\Tests\Functional\Api\Resource\Filter;

use ApiPlatform\Doctrine\Orm\Util\QueryNameGenerator;
use App\Doctrine\Filter\SearchMultiPropertyAliasFilter;
use App\Doctrine\Filter\SearchPropertyAliasFilter;
use App\Entity\Vocabulary\Botany\Taxonomy;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query\Expr\Join;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class LegacyAliasJoinReuseTest extends KernelTestCase
{
    public static function filters(): iterable
    {
        yield 'single property' => [SearchPropertyAliasFilter::class, 'parent.flat.value'];
        yield 'multiple properties' => [SearchMultiPropertyAliasFilter::class, ['parent.flat.value', 'parent.englishName']];
    }

    #[DataProvider('filters')]
    public function testUnrestrictedNestedJoinsAreReused(string $filterClass, string|array $target): void
    {
        $qb = self::getContainer()->get(EntityManagerInterface::class)->createQueryBuilder()->select('t')->from(Taxonomy::class, 't');
        $qb->leftJoin('t.parent', 'existingParent')->leftJoin('existingParent.flat', 'existingFlat');
        $filter = new $filterClass(properties: ['search' => $target]);
        $filter->apply($qb, new QueryNameGenerator(), Taxonomy::class, null, ['filters' => ['search' => 'oak']]);

        self::assertCount(3, $qb->getAllAliases());
        self::assertStringContainsString('unaccented(existingFlat.value)', (string) $qb->getDQLPart('where'));
    }

    #[DataProvider('filters')]
    public function testRestrictedOrUnrelatedJoinAliasesAreNotReused(string $filterClass, string|array $target): void
    {
        foreach (['unrelated', 'restricted', 'inner'] as $kind) {
            $qb = self::getContainer()->get(EntityManagerInterface::class)->createQueryBuilder()->select('t')->from(Taxonomy::class, 't');
            if ('unrelated' === $kind) {
                $qb->leftJoin('t.children', 'parent_a1');
            } elseif ('restricted' === $kind) {
                $qb->leftJoin('t.parent', 'parent_a1', Join::WITH, 'parent_a1.id > 0');
            } else {
                $qb->innerJoin('t.parent', 'parent_a1');
            }

            $filter = new $filterClass(properties: ['search' => $target]);
            $filter->apply($qb, new QueryNameGenerator(), Taxonomy::class, null, ['filters' => ['search' => 'oak']]);
            $aliases = $qb->getAllAliases();
            self::assertCount(count(array_unique($aliases)), $aliases, $kind);
            self::assertStringNotContainsString('unaccented(parent_a1.', (string) $qb->getDQLPart('where'), $kind);
            self::assertStringContainsString('LEFT JOIN t.parent parent_a2', $qb->getDQL(), $kind);
        }
    }
}
