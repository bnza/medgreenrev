<?php

namespace App\Tests\Functional\Api\Resource\Filter;

use ApiPlatform\Test\Client;
use App\Tests\Functional\AbstractApiTestCase;

class DataJoinParameterFilterTest extends AbstractApiTestCase
{
    public function testContextJoinFiltersWorkOnDirectAndNestedCollections(): void
    {
        $client = self::createClient();
        $members = $this->getCollectionMembers($client, '/api/data/context_stratigraphic_units');
        $this->assertNotEmpty($members);

        $contextIri = $members[0]['context']['@id'];
        $stratigraphicUnitIri = $members[0]['stratigraphicUnit']['@id'];
        $expected = array_filter($members, static fn (array $member): bool => $member['context']['@id'] === $contextIri);
        $this->assertSame($this->ids($expected), $this->getFilteredIds($client, '/api/data/context_stratigraphic_units', ['context' => $contextIri]));

        $parentId = basename($stratigraphicUnitIri);
        $nestedPath = '/api/data/stratigraphic_units/'.$parentId.'/contexts';
        $expectedNested = array_filter(
            $members,
            static fn (array $member): bool => $member['stratigraphicUnit']['@id'] === $stratigraphicUnitIri && $member['context']['@id'] === $contextIri,
        );
        $this->assertSame($this->ids($expectedNested), $this->getFilteredIds($client, $nestedPath, ['context' => $contextIri]));

        $unitNumbers = $this->getCollectionMembers($client, '/api/data/stratigraphic_units');
        $unitsByIri = [];
        foreach ($unitNumbers as $unit) {
            $unitsByIri[$unit['@id']] = (int) $unit['number'];
        }
        $minimumNumber = $unitsByIri[$stratigraphicUnitIri];
        $expectedRange = array_filter(
            $members,
            static fn (array $member): bool => $unitsByIri[$member['stratigraphicUnit']['@id']] >= $minimumNumber,
        );
        $this->assertSame(
            $this->ids($expectedRange),
            $this->getFilteredIds($client, '/api/data/context_stratigraphic_units', ['stratigraphicUnit.number[gte]' => $minimumNumber]),
        );
    }

    public function testSampleJoinUsesTypedIrisAndIntegerRanges(): void
    {
        $client = self::createClient();
        $members = $this->getCollectionMembers($client, '/api/data/sample_stratigraphic_units');
        $this->assertNotEmpty($members);

        $samples = $this->getCollectionMembers($client, '/api/data/samples');
        $samplesByIri = [];
        foreach ($samples as $sample) {
            $samplesByIri[$sample['@id']] = $sample;
        }

        $sampleIri = $members[0]['sample']['@id'];
        $expectedIri = array_filter($members, static fn (array $member): bool => $member['sample']['@id'] === $sampleIri);
        $this->assertSame($this->ids($expectedIri), $this->getFilteredIds($client, '/api/data/sample_stratigraphic_units', ['sample' => $sampleIri]));

        $year = (int) $samplesByIri[$sampleIri]['year'];
        $expectedYear = array_filter(
            $members,
            static fn (array $member): bool => (int) $samplesByIri[$member['sample']['@id']]['year'] >= $year,
        );
        $this->assertSame(
            $this->ids($expectedYear),
            $this->getFilteredIds($client, '/api/data/sample_stratigraphic_units', ['sample.year[gte]' => $year]),
        );

        $wrongTargetIri = $this->getCollectionMembers($client, '/api/data/contexts')[0]['@id'];
        $response = $this->apiRequest($client, 'GET', '/api/data/sample_stratigraphic_units?'.http_build_query(['sample' => $wrongTargetIri]));
        $this->assertSame(422, $response->getStatusCode(), $response->getContent(false));
    }

    public function testContextSubresourceMediaBooleanAndExistenceFilters(): void
    {
        $client = self::createClient();
        $connection = self::getContainer()->get('doctrine')->getConnection();
        $expectedPublic = array_map('intval', $connection->fetchFirstColumn(
            'SELECT DISTINCT csu.id FROM context_stratigraphic_units csu JOIN media_object_stratigraphic_units link ON link.item_id = csu.su_id JOIN media_objects mo ON mo.id = link.media_object_id WHERE mo.public = true ORDER BY csu.id',
        ));
        $expectedDescription = array_map('intval', $connection->fetchFirstColumn(
            'SELECT DISTINCT csu.id FROM context_stratigraphic_units csu JOIN media_object_stratigraphic_units link ON link.item_id = csu.su_id JOIN media_objects mo ON mo.id = link.media_object_id WHERE mo.public = true AND mo.description IS NOT NULL ORDER BY csu.id',
        ));
        $expectedMissingDescription = array_map('intval', $connection->fetchFirstColumn(
            'SELECT DISTINCT csu.id FROM context_stratigraphic_units csu JOIN media_object_stratigraphic_units link ON link.item_id = csu.su_id JOIN media_objects mo ON mo.id = link.media_object_id WHERE mo.public = true AND mo.description IS NULL ORDER BY csu.id',
        ));

        $this->assertNotEmpty($expectedPublic);
        $this->assertSame(
            $expectedPublic,
            $this->getFilteredIds($client, '/api/data/context_stratigraphic_units', ['stratigraphicUnit.mediaObjects.mediaObject.public' => 'true']),
        );
        $this->assertSame(
            $expectedDescription,
            $this->getFilteredIds($client, '/api/data/context_stratigraphic_units', ['exists[stratigraphicUnit.mediaObjects.mediaObject.description]' => 'true']),
        );
        $this->assertSame(
            $expectedMissingDescription,
            $this->getFilteredIds($client, '/api/data/context_stratigraphic_units', ['exists[stratigraphicUnit.mediaObjects.mediaObject.description]' => 'false']),
        );
    }

    public function testSedimentCoreDepthRangesSortingAndFeatureProviders(): void
    {
        $client = self::createClient();
        $allDepths = $this->getCollectionMembers($client, '/api/data/sediment_core_depths');
        $this->assertNotEmpty($allDepths);

        $minimum = (float) $allDepths[0]['depthMin'];
        $expectedIds = $this->ids(array_filter($allDepths, static fn (array $depth): bool => (float) $depth['depthMin'] >= $minimum));
        $query = ['depthMin[gte]' => (string) $minimum];
        $this->assertSame($expectedIds, $this->getFilteredIds($client, '/api/data/sediment_core_depths', $query));

        $siteIri = $allDepths[0]['sedimentCore']['site']['@id'];
        $siteDepths = array_filter($allDepths, static fn (array $depth): bool => $depth['sedimentCore']['site']['@id'] === $siteIri);
        $sitePath = '/api/data/sampling_sites/'.basename($siteIri).'/sediment_cores/depths';
        $this->assertSame($this->ids($siteDepths), $this->getFilteredIds($client, $sitePath, []));
        $expectedSiteDepths = array_filter($siteDepths, static fn (array $depth): bool => (float) $depth['depthMin'] >= $minimum);
        $this->assertNotEmpty($expectedSiteDepths);
        $this->assertSame($this->ids($expectedSiteDepths), $this->getFilteredIds($client, $sitePath, $query));

        $invalidRange = $this->apiRequest(
            $client,
            'GET',
            '/api/data/sediment_core_depths?'.http_build_query(['depthMin[gte]' => 'not-a-number']),
        );
        $this->assertSame(422, $invalidRange->getStatusCode(), $invalidRange->getContent(false));

        $sorted = $this->getCollectionMembers($client, '/api/data/sediment_core_depths', ['order[depthMin]' => 'asc']);
        $values = array_map(static fn (array $depth): float => (float) $depth['depthMin'], $sorted);
        $ordered = $values;
        sort($ordered, SORT_NUMERIC);
        $this->assertSame($ordered, $values);

        $filteredMembers = $this->getCollectionMembers($client, '/api/data/sediment_core_depths', $query);
        $expectedSiteIris = array_unique(array_column(array_column(array_column($filteredMembers, 'sedimentCore'), 'site'), '@id'));
        $featureQuery = http_build_query($query);
        $numberMatched = $this->apiRequest($client, 'GET', '/api/features/number_matched/sediment_core_depths?'.$featureQuery);
        $this->assertSame(200, $numberMatched->getStatusCode(), $numberMatched->getContent(false));
        $this->assertSame(count($expectedSiteIris), $numberMatched->toArray()['numberMatched']);

        $extent = $this->apiRequest($client, 'GET', '/api/features/extent_matched/sediment_core_depths?'.$featureQuery);
        $this->assertSame(200, $extent->getStatusCode(), $extent->getContent(false));
        $this->assertArrayHasKey('extent', $extent->toArray());

        $adminToken = $this->getUserToken($client, 'user_admin');
        $export = $this->apiRequest($client, 'GET', '/api/features/export/sediment_core_depths?'.$featureQuery, ['token' => $adminToken]);
        $this->assertSame(200, $export->getStatusCode(), $export->getContent(false));
    }

    public function testDecimalParameterValidatesScalarArrayAndRangeValues(): void
    {
        $client = self::createClient();
        $path = '/api/data/sediment_core_depths';
        $depths = $this->getCollectionMembers($client, $path);
        $this->assertNotEmpty($depths);

        $values = array_values(array_unique(array_column($depths, 'depthMin')));
        usort($values, static fn (string $a, string $b): int => (float) $a <=> (float) $b);
        $lower = $values[0];
        $upper = $values[count($values) - 1];
        $this->assertGreaterThan((float) $lower, (float) $upper);

        foreach ([
            ['depthMin' => $lower],
            ['depthMin' => [$lower, $upper]],
            ['depthMin[between]' => $lower.'..'.$upper],
        ] as $query) {
            $expected = array_filter($depths, static function (array $depth) use ($query, $lower, $upper): bool {
                $value = (float) $depth['depthMin'];

                return match (true) {
                    isset($query['depthMin[between]']) => $value >= (float) $lower && $value <= (float) $upper,
                    is_array($query['depthMin']) => $value === (float) $lower || $value === (float) $upper,
                    default => $value === (float) $lower,
                };
            });
            $this->assertNotEmpty($expected);
            $this->assertSame($this->ids($expected), $this->getFilteredIds($client, $path, $query));
        }

        foreach ([
            ['depthMin' => 'bad'],
            ['depthMin' => [$lower, 'bad']],
            ['depthMin[gte]' => 'bad'],
            ['depthMin[lte]' => ['bad']],
            ['depthMin[between]' => $lower.'..bad'],
            ['depthMin[between]' => 'bad..'.$upper],
            ['depthMin' => str_repeat('9', 129)],
        ] as $query) {
            $response = $this->apiRequest($client, 'GET', $path.'?'.http_build_query($query));
            $this->assertSame(422, $response->getStatusCode(), http_build_query($query).' '.$response->getContent(false));
        }

        $response = $this->apiRequest($client, 'GET', '/api/data/analyses/absolute_dating?probability%5Bgte%5D=bad');
        $this->assertSame(422, $response->getStatusCode(), $response->getContent(false));
    }

    public function testSedimentJoinSummaryIsSeparateFromAnalysisSummary(): void
    {
        $client = self::createClient();
        $connection = self::getContainer()->get('doctrine')->getConnection();
        $row = $connection->fetchAssociative('SELECT id, subject_id FROM analysis_sediment_core_depths ORDER BY id LIMIT 1');
        $this->assertIsArray($row);
        $this->assertSame(1, $connection->executeStatement(
            'UPDATE analysis_sediment_core_depths SET summary = ? WHERE id = ?',
            ['JoinCaseSensitiveMarker', $row['id']],
        ));

        $path = '/api/data/sediment_core_depths';
        $this->assertSame([(int) $row['subject_id']], $this->getFilteredIds($client, $path, ['analyses.summary' => 'CaseSensitiveMarker']));
        $this->assertSame([], $this->getFilteredIds($client, $path, ['analyses.summary' => 'casesensitivemarker']));
        $this->assertSame([], $this->getFilteredIds($client, $path, ['analyses.analysis.summary' => 'JoinCaseSensitiveMarker']));

        $expected = array_map('intval', $connection->fetchFirstColumn(
            'SELECT DISTINCT subject_id FROM analysis_sediment_core_depths WHERE summary IS NOT NULL ORDER BY subject_id',
        ));
        $this->assertSame($expected, $this->getFilteredIds($client, $path, ['exists[analyses.summary]' => 'true']));
    }

    public function testSedimentDepthOpenApiDocumentsMappedFilterPaths(): void
    {
        $client = self::createClient();
        $response = $client->request('GET', '/api/docs.jsonopenapi', [
            'headers' => ['Accept' => 'application/vnd.openapi+json'],
        ]);
        $this->assertSame(200, $response->getStatusCode(), $response->getContent(false));
        $paths = $response->toArray()['paths'];

        foreach ([
            '/api/data/sediment_core_depths',
            '/api/data/stratigraphic_units/{parentId}/sediment_cores/depths',
            '/api/data/sampling_sites/{parentId}/sediment_cores/depths',
            '/api/data/sediment_cores/{parentId}/stratigraphic_units/depths',
            '/api/features/sediment_core_depths',
            '/api/features/number_matched/sediment_core_depths',
            '/api/features/extent_matched/sediment_core_depths',
            '/api/features/export/sediment_core_depths',
        ] as $path) {
            $this->assertArrayHasKey($path, $paths);
            $parameters = array_column($paths[$path]['get']['parameters'], 'name');
            foreach (['analyses.summary', 'exists[analyses.summary]', 'analyses.analysis.summary', 'depthMin[gte]'] as $name) {
                $this->assertSame(1, count(array_keys($parameters, $name, true)), $path.' '.$name);
            }
            $this->assertNotContains('stratigraphicUnit.year', $parameters, $path);
            $this->assertNotContains('order[stratigraphicUnit.year]', $parameters, $path);
        }
    }

    /** @return list<array<string, mixed>> */
    private function getCollectionMembers(Client $client, string $path, array $parameters = []): array
    {
        $members = [];
        $page = 1;
        $totalItems = null;

        do {
            $query = http_build_query(array_merge($parameters, ['itemsPerPage' => 100, 'page' => $page]));
            $response = $this->apiRequest($client, 'GET', $path.'?'.$query);
            $this->assertSame(200, $response->getStatusCode(), $path.'?'.$query.' '.$response->getContent(false));
            $data = $response->toArray();
            $totalItems ??= (int) $data['totalItems'];
            $members = array_merge($members, $data['member']);
            ++$page;
        } while (count($members) < $totalItems);

        $this->assertCount($totalItems, $members);

        return $members;
    }

    private function getFilteredIds(Client $client, string $path, array $parameters): array
    {
        return $this->ids($this->getCollectionMembers($client, $path, $parameters));
    }

    private function ids(array $members): array
    {
        $ids = array_map('intval', array_column($members, 'id'));
        sort($ids, SORT_NUMERIC);

        return $ids;
    }
}