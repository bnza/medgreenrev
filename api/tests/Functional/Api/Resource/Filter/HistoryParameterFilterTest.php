<?php

namespace App\Tests\Functional\Api\Resource\Filter;

use ApiPlatform\Test\Client;
use App\Tests\Functional\AbstractApiTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class HistoryParameterFilterTest extends AbstractApiTestCase
{
    private const string SOURCES = '/api/data/history/written_sources';
    private const string CITED_WORKS = '/api/data/history/written_sources_cited_works';

    public static function sourceSearchCases(): iterable
    {
        $author = 'author=%2Fapi%2Fvocabulary%2Fhistory%2Fauthors%2F4';
        $otherAuthor = 'author=%2Fapi%2Fvocabulary%2Fhistory%2Fauthors%2F1';

        // Sources 80 and 81 share author Abū l-Khayr, variant Abū l-Jayr.
        yield 'title branch with author' => ['search=filaha&'.$author, [80]];
        yield 'author value branch with same join' => ['search=khayr&author.value=khayr&'.$author, [80, 81]];
        yield 'author variant branch with same join' => ['search=jayr&author.value=khayr&'.$author, [80, 81]];
        yield 'unaccented author value' => ['search=dinawari&author.value=hanifa&author=%2Fapi%2Fvocabulary%2Fhistory%2Fauthors%2F2', [76, 77, 78]];
        yield 'unaccented author variant' => ['search=bujari&author.value=bukhari&author=%2Fapi%2Fvocabulary%2Fhistory%2Fauthors%2F7', [84, 85, 86, 87]];
        yield 'variant with restrictive title' => ['title=filaha&'.$author.'&search=jayr', [80]];
        yield 'conflicting author' => ['search=jayr&'.$otherAuthor, []];
        yield 'conflicting author value' => ['search=jayr&author.value=wahhab', []];
        yield 'no OR branch matches' => ['search=not-a-history-fixture&'.$author, []];
    }

    #[DataProvider('sourceSearchCases')]
    public function testSourceSearchComposition(string $query, array $expected): void
    {
        $client = self::createClient();
        $this->assertSame($expected, $this->getIds($client, self::SOURCES, $query.'&order%5Bid%5D=asc'));
    }

    public static function citedSearchCases(): iterable
    {
        $author = 'writtenSource.author=%2Fapi%2Fvocabulary%2Fhistory%2Fauthors%2F4';
        $wrongAuthor = 'writtenSource.author=%2Fapi%2Fvocabulary%2Fhistory%2Fauthors%2F1';
        $nested = self::SOURCES.'/80/cited_works';

        yield 'collection title' => [self::CITED_WORKS, 'search=filaha&'.$author, [12, 13, 14, 15, 16, 17, 18]];
        yield 'collection author' => [self::CITED_WORKS, 'search=khayr&'.$author, [12, 13, 14, 15, 16, 17, 18, 19, 20]];
        yield 'collection unaccented author' => [self::CITED_WORKS, 'search=dinawari&writtenSource.author=%2Fapi%2Fvocabulary%2Fhistory%2Fauthors%2F2', [5, 6, 7]];
        yield 'collection unaccented variant' => [self::CITED_WORKS, 'search=bujari&writtenSource.author=%2Fapi%2Fvocabulary%2Fhistory%2Fauthors%2F7', [24, 25, 26, 27, 28]];
        yield 'collection variant and same source join' => [self::CITED_WORKS, 'writtenSource.title=filaha&'.$author.'&search=jayr', [12, 13, 14, 15, 16, 17, 18]];
        yield 'collection conflicting association' => [self::CITED_WORKS, 'search=jayr&'.$wrongAuthor, []];
        yield 'nested title' => [$nested, 'search=filaha&'.$author, [12, 13, 14, 15, 16, 17, 18]];
        yield 'nested author' => [$nested, 'search=khayr&'.$author, [12, 13, 14, 15, 16, 17, 18]];
        yield 'nested unaccented variant' => [self::SOURCES.'/84/cited_works', 'search=bujari&writtenSource.author=%2Fapi%2Fvocabulary%2Fhistory%2Fauthors%2F7', [24]];
        yield 'nested variant and same source join' => [$nested, 'search=jayr&writtenSource.title=filaha&'.$author, [12, 13, 14, 15, 16, 17, 18]];
        yield 'nested other source excluded' => [$nested, 'search=jayr&writtenSource.title=umdati&'.$author, []];
        yield 'nested conflicting association' => [$nested, 'search=jayr&'.$wrongAuthor, []];
        yield 'other nested source scope' => [self::SOURCES.'/81/cited_works', 'search=jayr&'.$author, [19, 20]];
    }

    #[DataProvider('citedSearchCases')]
    public function testCitedWorkSearchComposition(string $path, string $query, array $expected): void
    {
        $client = self::createClient();
        $this->assertSame($expected, $this->getIds($client, $path, $query.'&order%5Bid%5D=asc'));
    }

    public static function rangeCases(): iterable
    {
        // For source 75, cited works 1..4 have intervals [2025,2025],
        // [2024,2025], [2025,2026], and [2026,2026], respectively.
        $cases = [
            'scalar' => ['yearCompleted=2025', [1, 2, 3]],
            'scalar outside' => ['yearCompleted=2023', []],
            'array exact overlap' => ['yearCompleted%5B%5D=2024&yearCompleted%5B%5D=2026', [2, 3, 4]],
            'array outside' => ['yearCompleted%5B%5D=2022&yearCompleted%5B%5D=2023', []],
            'gt' => ['yearCompleted%5Bgt%5D=2025', [3, 4]],
            'gte' => ['yearCompleted%5Bgte%5D=2025', [1, 2, 3, 4]],
            'lt' => ['yearCompleted%5Blt%5D=2025', [2]],
            'lte' => ['yearCompleted%5Blte%5D=2025', [1, 2, 3]],
            'between' => ['yearCompleted%5Bbetween%5D=2024..2024', [2]],
            'between upper boundary' => ['yearCompleted%5Bbetween%5D=2026..2026', [3, 4]],
        ];

        foreach ($cases as $name => [$query, $expected]) {
            yield 'collection '.$name => [self::CITED_WORKS, 'writtenSource=%2Fapi%2Fdata%2Fhistory%2Fwritten_sources%2F75&'.$query, $expected];
            yield 'nested '.$name => [self::SOURCES.'/75/cited_works', $query, $expected];
        }
    }

    #[DataProvider('rangeCases')]
    public function testYearOverlap(string $path, string $query, array $expected): void
    {
        $client = self::createClient();
        $this->assertSame($expected, $this->getIds($client, $path, $query.'&order%5Bid%5D=asc'));
    }

    public static function invalidRangeCases(): iterable
    {
        foreach ([self::CITED_WORKS, self::SOURCES.'/75/cited_works'] as $path) {
            yield $path.' scalar' => [$path, 'yearCompleted=not-a-year'];
            yield $path.' operator' => [$path, 'yearCompleted%5Bgte%5D=not-a-year'];
            yield $path.' between' => [$path, 'yearCompleted%5Bbetween%5D=2024..not-a-year'];
            yield $path.' incomplete between' => [$path, 'yearCompleted%5Bbetween%5D=2025'];
            yield $path.' decimal' => [$path, 'yearCompleted%5Bgte%5D=2024.5'];
            yield $path.' overflow' => [$path, 'yearCompleted%5Bgte%5D=99999999999999'];
            yield $path.' invalid array' => [$path, 'yearCompleted%5B%5D=2025&yearCompleted%5B%5D=bad'];
        }
    }

    #[DataProvider('invalidRangeCases')]
    public function testInvalidYearIsRejected(string $path, string $query): void
    {
        $client = self::createClient();
        $response = $this->apiRequest($client, 'GET', $path.'?'.$query);
        $this->assertSame(422, $response->getStatusCode(), $path.'?'.$query);
    }

    public static function mixedOrderCases(): iterable
    {
        $lower = 'order%5Bcenturies.century.chronologyLower%5D=asc';
        $upper = 'order%5Bcenturies.century.chronologyUpper%5D=desc';
        $idAsc = 'order%5Bid%5D=asc';
        $idDesc = 'order%5Bid%5D=desc';

        // Ascending uses the earliest lower bound, descending the latest upper
        // bound. Sources 100, 101, 102 and 108 each have two centuries.
        yield 'id first then century descending' => [$idAsc.'&'.$upper, range(75, 108)];
        yield 'century descending then id' => [$upper.'&'.$idAsc, [
            103, 104, 105, 93, 95, 100, 101, 79, 92, 99, 102, 107,
            75, 80, 81, 83, 88, 89, 90, 91, 96, 97, 108,
            94, 106, 76, 77, 78, 84, 85, 86, 87, 98, 82,
        ]];
        yield 'id first then century ascending' => [$idDesc.'&'.$lower, range(108, 75)];
        yield 'invalid century sort before id' => ['order%5Bcenturies.century.chronologyLower%5D=invalid&'.$idAsc, range(75, 108)];
        yield 'array century sort before id' => ['order%5Bcenturies.century.chronologyLower%5D%5B%5D=asc&'.$idAsc, range(75, 108)];
        yield 'unknown sort before id' => ['order%5Bunknown%5D=asc&'.$idAsc, range(75, 108)];
        yield 'century ascending then id' => [$lower.'&'.$idDesc, [
            82, 98, 87, 86, 85, 84, 78, 77, 76, 108, 106, 94,
            102, 97, 96, 91, 90, 89, 88, 83, 81, 80, 75,
            107, 101, 100, 99, 92, 79, 95, 93, 105, 104, 103,
        ]];
    }

    #[DataProvider('mixedOrderCases')]
    public function testMixedOrderRespectsRequestPrecedence(string $query, array $expected): void
    {
        $client = self::createClient();
        $this->assertSame($expected, $this->getIds($client, self::SOURCES, $query));
    }

    public function testHistoryFilterDocumentation(): void
    {
        $client = self::createClient();
        $response = $this->apiRequest($client, 'GET', '/api/docs.jsonopenapi', ['headers' => ['Accept' => 'application/vnd.openapi+json']]);
        $this->assertSame(200, $response->getStatusCode());
        $paths = $response->toArray()['paths'];

        foreach (['/api/data/history/written_sources_cited_works', '/api/data/history/written_sources/{parentId}/cited_works'] as $path) {
            $parameters = $paths[$path]['get']['parameters'];
            foreach (['yearCompleted' => 'integer', 'yearCompleted[]' => 'array', 'yearCompleted[gt]' => 'integer', 'yearCompleted[gte]' => 'integer', 'yearCompleted[lt]' => 'integer', 'yearCompleted[lte]' => 'integer', 'yearCompleted[between]' => 'string', 'search' => 'string'] as $name => $type) {
                $entries = array_values(array_filter($parameters, static fn (array $parameter): bool => $parameter['name'] === $name));
                $this->assertCount(1, $entries, $path.' '.$name);
                $this->assertSame($type, $entries[0]['schema']['type'], $path.' '.$name);
            }
        }

        $parameters = $paths['/api/data/history/written_sources']['get']['parameters'];
        foreach (['order[id]', 'order[centuries.century.chronologyLower]', 'order[centuries.century.chronologyUpper]'] as $name) {
            $entries = array_values(array_filter($parameters, static fn (array $parameter): bool => $parameter['name'] === $name));
            $this->assertCount(1, $entries, $name);
            $this->assertSame(['asc', 'desc'], $entries[0]['schema']['enum']);
            $this->assertArrayNotHasKey('default', $entries[0]['schema']);
        }
    }

    private function getIds(Client $client, string $path, string $query): array
    {
        $url = $path.'?itemsPerPage=100&'.$query;
        $response = $this->apiRequest($client, 'GET', $url);
        $this->assertSame(200, $response->getStatusCode(), $url.' '.$response->getContent(false));
        $data = $response->toArray();
        $this->assertSame($data['totalItems'], count($data['member']), $url);

        return array_column($data['member'], 'id');
    }
}
