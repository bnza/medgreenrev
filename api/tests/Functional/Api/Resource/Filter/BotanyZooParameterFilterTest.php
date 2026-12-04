<?php

namespace App\Tests\Functional\Api\Resource\Filter;

use ApiPlatform\Test\Client;
use App\Tests\Functional\AbstractApiTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class BotanyZooParameterFilterTest extends AbstractApiTestCase
{
    public static function resources(): iterable
    {
        yield 'seed' => ['botany/seeds', 'botany_seeds', 'botany'];
        yield 'charcoal' => ['botany/charcoals', 'botany_charcoals', 'botany'];
        yield 'bone' => ['zoo/bones', 'zoo_bones', 'zoo'];
        yield 'tooth' => ['zoo/teeth', 'zoo_teeth', 'zoo'];
    }

    #[DataProvider('resources')]
    public function testSearchAndRangeOnCollectionAndNestedRoutes(string $resource, string $table, string $vocabulary): void
    {
        $client = self::createClient();
        $connection = self::getContainer()->get('doctrine')->getConnection();
        $row = $connection->fetchAssociative("SELECT t.id, t.stratigraphic_unit_id, s.site_id, s.year, a.code
            FROM $table t JOIN sus s ON s.id = t.stratigraphic_unit_id
            JOIN archaeological_sites a ON a.id = s.site_id
            WHERE a.code ~ '^[A-Za-z]+$' ORDER BY t.id LIMIT 1");
        $this->assertIsArray($row, $resource.' needs a fixture with an alphabetic site code');

        $base = '/api/data/'.$resource;
        $su = '/api/data/stratigraphic_units/'.$row['stratigraphic_unit_id'].'/'.$resource;
        $site = '/api/data/archaeological_sites/'.$row['site_id'].'/'.$resource;
        $id = (int) $row['id'];
        $code = strtolower($row['code']);
        $year = (int) $row['year'];

        $siteIds = $this->sqlIds($table, 'UPPER(a.code) LIKE ?', ['%'.strtoupper($code)]);
        $idIds = $this->sqlIds($table, 'CAST(t.id AS TEXT) LIKE ?', ['%'.$id]);
        $bothIds = $this->sqlIds($table, 'UPPER(a.code) LIKE ? AND CAST(t.id AS TEXT) LIKE ?', ['%'.strtoupper($code), '%'.$id]);
        $this->assertNotEmpty($bothIds);
        $this->assertSame($siteIds, $this->ids($client, $base, ['search' => $code]));
        $this->assertSame($idIds, $this->ids($client, $base, ['search' => (string) $id]));
        $this->assertSame($bothIds, $this->ids($client, $base, ['search' => $code.' '.$id]));
        $this->assertSame([], $this->ids($client, $base, ['search' => 'NOEXISTINGSITECODE']));

        foreach ([
            [$base, '1 = 1', []],
            [$su, 's.id = ?', [(int) $row['stratigraphic_unit_id']]],
            [$site, 's.site_id = ?', [(int) $row['site_id']]],
        ] as [$path, $scope, $values]) {
            $expected = $this->sqlIds($table, $scope.' AND s.year BETWEEN ? AND ?', [...$values, $year, $year]);
            $this->assertNotEmpty($expected, $path);
            $this->assertSame($expected, $this->ids($client, $path, ['stratigraphicUnit.year[between]' => $year.'..'.$year]), $path);
            $this->assertSame(
                $this->sqlIds($table, $scope.' AND s.year > ?', [...$values, $year]),
                $this->ids($client, $path, ['stratigraphicUnit.year[gt]' => $year]),
                $path,
            );
            $this->assertSame(
                $this->sqlIds($table, $scope.' AND UPPER(a.code) LIKE ? AND CAST(t.id AS TEXT) LIKE ?', [...$values, '%'.strtoupper($code), '%'.$id]),
                $this->ids($client, $path, ['search' => $code.' '.$id]),
                $path,
            );
            $response = $this->apiRequest($client, 'GET', $path.'?stratigraphicUnit.year%5Bgte%5D=invalid');
            $this->assertSame(422, $response->getStatusCode(), $path.' '.$response->getContent(false));
        }
    }

    #[DataProvider('resources')]
    public function testTaxonomyIriExistenceAndOrdering(string $resource, string $table, string $vocabulary): void
    {
        $client = self::createClient();
        $connection = self::getContainer()->get('doctrine')->getConnection();
        $row = $connection->fetchAssociative("SELECT t.voc_taxonomy_id, s.id AS su_id, s.site_id FROM $table t JOIN sus s ON s.id = t.stratigraphic_unit_id WHERE t.voc_taxonomy_id IS NOT NULL ORDER BY t.id LIMIT 1");
        $this->assertIsArray($row);
        $path = '/api/data/'.$resource;
        $taxonomyId = (int) $row['voc_taxonomy_id'];
        foreach ([
            [$path, '1 = 1', []],
            ['/api/data/stratigraphic_units/'.$row['su_id'].'/'.$resource, 's.id = ?', [(int) $row['su_id']]],
            ['/api/data/archaeological_sites/'.$row['site_id'].'/'.$resource, 's.site_id = ?', [(int) $row['site_id']]],
        ] as [$scopedPath, $scope, $values]) {
            $expected = $this->sqlIds($table, $scope.' AND t.voc_taxonomy_id = ?', [...$values, $taxonomyId]);
            $this->assertNotEmpty($expected, $scopedPath);
            $this->assertSame($expected, $this->ids($client, $scopedPath, ['taxonomy' => '/api/vocabulary/'.$vocabulary.'/taxonomies/'.$taxonomyId]));

            $response = $this->apiRequest($client, 'GET', $scopedPath.'?'.http_build_query(['taxonomy' => '/api/data/archaeological_sites/'.$row['site_id']]));
            $this->assertSame(422, $response->getStatusCode(), $scopedPath.' '.$response->getContent(false));
        }

        foreach (['true' => 'IS NOT NULL', 'false' => 'IS NULL'] as $value => $predicate) {
            $this->assertSame($this->sqlIds($table, 't.notes '.$predicate), $this->ids($client, $path, ['exists[notes]' => $value]));
        }

        $all = $this->sqlIds($table);
        $this->assertNotEmpty($all);
        $this->assertSame($all, $this->ids($client, $path, ['order[id]' => 'asc'], sort: false));
        $this->assertSame(array_reverse($all), $this->ids($client, $path, ['order[id]' => 'desc'], sort: false));
    }

    #[DataProvider('resources')]
    public function testPartialSearchArrayCombinesValues(string $resource, string $table, string $vocabulary): void
    {
        $client = self::createClient();
        $connection = self::getContainer()->get('doctrine')->getConnection();
        $notes = $connection->fetchFirstColumn("SELECT DISTINCT notes FROM $table WHERE notes IS NOT NULL AND notes <> '' ORDER BY notes LIMIT 2");
        $this->assertCount(2, $notes);
        $path = '/api/data/'.$resource;
        $first = $this->ids($client, $path, ['notes' => $notes[0]]);
        $second = $this->ids($client, $path, ['notes' => $notes[1]]);
        $this->assertNotEmpty($first);
        $this->assertNotEmpty($second);
        $expected = array_values(array_unique([...$first, ...$second]));
        sort($expected);
        $this->assertSame($expected, $this->ids($client, $path, ['notes' => $notes]));
    }

    #[DataProvider('resources')]
    public function testSmallintFiltersRejectOperandsOutsideDatabaseRange(string $resource, string $table, string $vocabulary): void
    {
        $client = self::createClient();
        $path = '/api/data/'.$resource;
        foreach (['analyses.analysis.year', 'stratigraphicUnit.chronologyLower', 'stratigraphicUnit.chronologyUpper', 'analyses.analysis.status'] as $property) {
            foreach (['-32768', '32767'] as $boundary) {
                $response = $this->apiRequest($client, 'GET', $path.'?'.http_build_query([$property => $boundary]));
                $this->assertSame(200, $response->getStatusCode(), $response->getContent(false));
            }

            $queries = [
                [$property => '32768'],
                [$property => '-32769'],
                [$property => ['1', '32768']],
            ];
            if ('analyses.analysis.status' !== $property) {
                $queries[] = [$property.'[gte]' => '32768'];
                $queries[] = [$property.'[between]' => '-32769..1'];
                $queries[] = [$property.'[between]' => '1..32768'];
            }

            foreach ($queries as $query) {
                $response = $this->apiRequest($client, 'GET', $path.'?'.http_build_query($query));
                $this->assertSame(422, $response->getStatusCode(), http_build_query($query).' '.$response->getContent(false));
            }
        }
    }

    public static function booleanResources(): iterable
    {
        yield 'seed' => ['botany/seeds', 'botany_seeds', 'cf'];
        yield 'charcoal' => ['botany/charcoals', 'botany_charcoals', 'cf'];
        yield 'tooth' => ['zoo/teeth', 'zoo_teeth', 'connected'];
    }

    #[DataProvider('booleanResources')]
    public function testBooleanFiltersMatchBothValues(string $resource, string $table, string $property): void
    {
        $client = self::createClient();
        foreach (['true' => 'TRUE', 'false' => 'FALSE'] as $value => $sqlValue) {
            $expected = $this->sqlIds($table, 't.'.$property.' = '.$sqlValue);
            $this->assertNotEmpty($expected, $resource.' '.$property.'='.$value);
            $this->assertSame($expected, $this->ids($client, '/api/data/'.$resource, [$property => $value]));
        }
    }

    public function testBoneEndsPreservedExactAndBitmapStrategies(): void
    {
        $client = self::createClient();
        $path = '/api/data/zoo/bones';
        $column = 't.voc_bone_end_preserved_id';
        $exact = $this->sqlIds('zoo_bones', $column.' = 1');
        $both = $this->sqlIds('zoo_bones', '('.$column.' & 3) = 3');
        $any = $this->sqlIds('zoo_bones', '('.$column.' & 3) > 0');
        $this->assertNotEmpty($exact);
        $this->assertNotEmpty($both);
        $this->assertGreaterThan(count($both), count($any));
        $this->assertSame($exact, $this->ids($client, $path, ['endsPreserved' => '1']));
        $this->assertSame($exact, $this->ids($client, $path, ['endsPreserved' => '/api/vocabulary/zoo/bone_end_preserved/1']));
        $this->assertSame($this->sqlIds('zoo_bones', $column.' IN (1, 2)'), $this->ids($client, $path, [
            'endsPreserved' => ['/api/vocabulary/zoo/bone_end_preserved/1', '/api/vocabulary/zoo/bone_end_preserved/2'],
        ]));
        $this->assertSame($this->sqlIds('zoo_bones', $column.' IN (1, 2)'), $this->ids($client, $path, ['endsPreserved' => [1, 2]]));
        $this->assertSame($both, $this->ids($client, $path, ['endsPreserved[and]' => '3']));
        $this->assertSame($any, $this->ids($client, $path, ['endsPreserved[any]' => '3']));
        $this->assertSame($both, $this->ids($client, $path, ['endsPreserved[and]' => '/api/vocabulary/zoo/bone_end_preserved/3']));
        $this->assertSame([], $this->ids($client, $path, ['endsPreserved' => '/api/vocabulary/zoo/bone_end_preserved/999999']));
        $this->assertSame([], $this->ids($client, $path, ['endsPreserved' => '999999']));
        foreach (['endsPreserved', 'endsPreserved[and]'] as $name) {
            $response = $this->apiRequest($client, 'GET', $path.'?'.http_build_query([$name => '/api/data/archaeological_sites/1']));
            $this->assertSame(422, $response->getStatusCode(), $response->getContent(false));
        }
    }

    #[DataProvider('resources')]
    public function testFeatureMatchedOperationsApplyFilters(string $resource, string $table, string $vocabulary): void
    {
        $client = self::createClient();
        $connection = self::getContainer()->get('doctrine')->getConnection();
        $year = $connection->fetchOne("SELECT s.year FROM $table t JOIN sus s ON s.id = t.stratigraphic_unit_id WHERE s.year IS NOT NULL ORDER BY t.id LIMIT 1");
        $this->assertNotFalse($year);
        $siteCount = (int) $connection->fetchOne("SELECT COUNT(DISTINCT s.site_id) FROM $table t JOIN sus s ON s.id = t.stratigraphic_unit_id WHERE s.year = ?", [$year]);
        $this->assertGreaterThan(0, $siteCount);
        $query = http_build_query(['stratigraphicUnit.year' => $year]);
        $token = $this->getUserToken($client, 'user_admin');

        $number = $this->apiRequest($client, 'GET', '/api/features/number_matched/'.$resource.'?'.$query, ['token' => $token]);
        $this->assertSame(200, $number->getStatusCode(), $number->getContent(false));
        $this->assertSame($siteCount, $number->toArray()['numberMatched']);

        $extent = $this->apiRequest($client, 'GET', '/api/features/extent_matched/'.$resource.'?'.$query, ['token' => $token]);
        $this->assertSame(200, $extent->getStatusCode(), $extent->getContent(false));
        $this->assertArrayHasKey('extent', $extent->toArray());

        $invalid = $this->apiRequest($client, 'GET', '/api/features/number_matched/'.$resource.'?stratigraphicUnit.year%5Bgte%5D=invalid', ['token' => $token]);
        $this->assertSame(422, $invalid->getStatusCode(), $invalid->getContent(false));
    }

    #[DataProvider('resources')]
    public function testGrantedFilterForAnonymousAdministratorAndOrdinaryUser(string $resource, string $table, string $vocabulary): void
    {
        $client = self::createClient();
        $path = '/api/data/'.$resource;
        $all = $this->sqlIds($table);
        $ordinary = $this->sqlIds($table, 'EXISTS (SELECT 1 FROM auth.site_user_privileges p JOIN auth.users u ON u.id = p.user_id WHERE p.site_id = s.site_id AND u.email = ?)', ['user_base@example.com']);
        $this->assertNotEmpty($all);
        $this->assertNotEmpty($ordinary);
        $this->assertGreaterThan(count($ordinary), count($all));

        $this->assertSame([], $this->ids($client, $path, ['granted' => 'true']));
        $this->assertSame($all, $this->ids($client, $path, ['granted' => 'false']));
        $adminToken = $this->getUserToken($client, 'user_admin');
        $this->assertSame($all, $this->ids($client, $path, ['granted' => 'true'], $adminToken));
        $userToken = $this->getUserToken($client, 'user_base');
        $this->assertSame($ordinary, $this->ids($client, $path, ['granted' => 'true'], $userToken));
        $this->assertSame($all, $this->ids($client, $path, ['granted' => 'false'], $userToken));
    }

    #[DataProvider('resources')]
    public function testCollectionFeatureAndItemOpenApiMetadata(string $resource, string $table, string $vocabulary): void
    {
        $client = self::createClient();
        $response = $client->request('GET', '/api/docs.jsonopenapi', ['headers' => ['Accept' => 'application/vnd.openapi+json']]);
        $this->assertSame(200, $response->getStatusCode());
        $paths = $response->toArray()['paths'];
        $collectionPaths = [
            '/api/data/'.$resource,
            '/api/data/stratigraphic_units/{parentId}/'.$resource,
            '/api/data/archaeological_sites/{parentId}/'.$resource,
            '/api/features/'.$resource,
            '/api/features/export/'.$resource,
            '/api/features/number_matched/'.$resource,
            '/api/features/extent_matched/'.$resource,
        ];
        $filters = ['search', 'taxonomy', 'notes[]', 'exists[notes]', 'granted', 'order[id]', 'stratigraphicUnit.year[gte]'];
        if ('zoo/bones' === $resource) {
            $filters[] = 'endsPreserved[and]';
            $filters[] = 'endsPreserved[any]';
        }
        foreach ($collectionPaths as $path) {
            $this->assertArrayHasKey($path, $paths);
            $this->assertArrayHasKey('get', $paths[$path]);
            $parameters = array_column($paths[$path]['get']['parameters'] ?? [], 'name');
            foreach ($filters as $filter) {
                $this->assertSame(1, count(array_keys($parameters, $filter, true)), $path.' '.$filter);
            }
            if ('zoo/bones' === $resource) {
                $entries = $paths[$path]['get']['parameters'];
                $arrayEntry = current(array_filter($entries, static fn (array $parameter): bool => 'endsPreserved[]' === $parameter['name']));
                $this->assertSame([['type' => 'string'], ['type' => 'integer']], $arrayEntry['schema']['items']['oneOf']);
            }
        }

        $itemPath = '/api/data/'.$resource.'/{id}';
        $this->assertArrayHasKey($itemPath, $paths);
        foreach (['get', 'patch', 'delete'] as $method) {
            $this->assertArrayHasKey($method, $paths[$itemPath]);
            $queryParameters = array_filter($paths[$itemPath][$method]['parameters'] ?? [], static fn (array $parameter): bool => 'query' === ($parameter['in'] ?? null));
            $this->assertSame([], array_values($queryParameters), $method.' '.$itemPath.' must not expose collection filters');
        }

        $collection = $this->apiRequest($client, 'GET', '/api/data/'.$resource);
        $this->assertSame(200, $collection->getStatusCode());
        $variables = array_column($collection->toArray()['search']['mapping'] ?? [], 'variable');
        foreach (['search', 'taxonomy', 'exists[notes]', 'granted', 'order[id]'] as $filter) {
            $this->assertContains($filter, $variables, $resource.' Hydra mapping');
        }
    }

    private function sqlIds(string $table, string $where = '1 = 1', array $parameters = []): array
    {
        $connection = self::getContainer()->get('doctrine')->getConnection();

        return array_map('intval', $connection->fetchFirstColumn(
            "SELECT t.id FROM $table t JOIN sus s ON s.id = t.stratigraphic_unit_id JOIN archaeological_sites a ON a.id = s.site_id WHERE $where ORDER BY t.id",
            $parameters,
        ));
    }

    private function ids(Client $client, string $path, array $parameters = [], ?string $token = null, bool $sort = true): array
    {
        $ids = [];
        $page = 1;
        do {
            $query = http_build_query(array_merge($parameters, ['itemsPerPage' => 100, 'page' => $page]));
            $response = $this->apiRequest($client, 'GET', $path.'?'.$query, null === $token ? [] : ['token' => $token]);
            $this->assertSame(200, $response->getStatusCode(), $path.'?'.$query.' '.$response->getContent(false));
            $data = $response->toArray();
            $total = (int) $data['totalItems'];
            $members = $data['member'];
            $this->assertTrue([] !== $members || count($ids) >= $total, 'Empty page before all results were returned: '.$path);
            $ids = array_merge($ids, array_map('intval', array_column($members, 'id')));
            ++$page;
        } while (count($ids) < $total);
        $this->assertCount($total, $ids, $path);
        if ($sort) {
            sort($ids, SORT_NUMERIC);
        }

        return $ids;
    }
}