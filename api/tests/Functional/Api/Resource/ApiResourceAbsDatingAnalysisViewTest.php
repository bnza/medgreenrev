<?php

namespace App\Tests\Functional\Api\Resource;

use ApiPlatform\Test\Client;
use App\Tests\Functional\AbstractApiTestCase;

class ApiResourceAbsDatingAnalysisViewTest extends AbstractApiTestCase
{
    public function testGetCollection(): void
    {
        $client = self::createClient();

        $response = $this->apiRequest($client, 'GET', '/api/data/analyses/absolute_dating');
        $this->assertSame(200, $response->getStatusCode());

        $data = $response->toArray();
        $this->assertIsArray($data['member'] ?? null, 'Expected collection "member" to be an array');
        $this->assertNotEmpty($data['member'], 'Expected collection to contain at least one item');

        $first = $data['member'][0];
        $this->assertArrayHasKey('@id', $first);
        $this->assertArrayHasKey('id', $first);
        $this->assertArrayHasKey('analysis', $first);
        $this->assertArrayHasKey('resourceLabel', $first);
        $this->assertArrayHasKey('stratigraphicUnit', $first);
        $this->assertStringContainsString('/api/data/analyses/absolute_dating/', $first['@id']);
    }

    public function testGetItem(): void
    {
        $client = self::createClient();

        $collectionResponse = $this->apiRequest($client, 'GET', '/api/data/analyses/absolute_dating');
        $this->assertSame(200, $collectionResponse->getStatusCode());
        $collection = $collectionResponse->toArray();
        $this->assertNotEmpty($collection['member']);

        $first = $collection['member'][0];
        $iri = $first['@id'];

        $itemResponse = $this->apiRequest($client, 'GET', $iri);
        $this->assertSame(200, $itemResponse->getStatusCode());
        $item = $itemResponse->toArray();

        $this->assertSame($first['id'], $item['id']);
        $this->assertSame($first['@id'], $item['@id']);
        $this->assertSame($first['resourceLabel'], $item['resourceLabel']);
        $this->assertSame($first['datingLower'] ?? null, $item['datingLower'] ?? null);
        $this->assertSame($first['datingUpper'] ?? null, $item['datingUpper'] ?? null);
    }

    public function testGetSubresourceCollection(): void
    {
        $client = self::createClient();

        $collectionResponse = $this->apiRequest($client, 'GET', '/api/data/analyses/absolute_dating');
        $this->assertSame(200, $collectionResponse->getStatusCode());
        $collection = $collectionResponse->toArray();
        $this->assertNotEmpty($collection['member']);

        $first = $collection['member'][0];
        $analysisIri = $first['analysis']['@id'] ?? $first['analysis'];
        $analysisId = (int) basename($analysisIri);

        $subresourceUri = sprintf('/api/data/analyses/%d/absolute_dating', $analysisId);
        $subresourceResponse = $this->apiRequest($client, 'GET', $subresourceUri);
        $this->assertSame(200, $subresourceResponse->getStatusCode());

        $subresourceData = $subresourceResponse->toArray();
        $this->assertIsArray($subresourceData['member'] ?? null);
        $this->assertNotEmpty($subresourceData['member']);

        foreach ($subresourceData['member'] as $member) {
            $memberAnalysisIri = $member['analysis']['@id'] ?? $member['analysis'];
            $this->assertSame($analysisIri, $memberAnalysisIri);
        }
    }

    public function testCsvExport(): void
    {
        $client = self::createClient();

        $response = $this->apiRequest($client, 'GET', '/api/data/analyses/absolute_dating', [
            'headers' => ['Accept' => 'text/csv'],
        ]);

        $this->assertSame(200, $response->getStatusCode());
        $headers = $response->getHeaders(false);
        $this->assertArrayHasKey('content-type', array_change_key_case($headers, CASE_LOWER));
        $contentType = $headers['content-type'][0] ?? ($headers['Content-Type'][0] ?? null);
        $this->assertNotNull($contentType);
        $this->assertStringStartsWith('text/csv', strtolower($contentType));
    }

    public function testFilteringParameters(): void
    {
        $client = self::createClient();

        $collectionResponse = $this->apiRequest($client, 'GET', '/api/data/analyses/absolute_dating');
        $this->assertSame(200, $collectionResponse->getStatusCode());
        $members = $collectionResponse->toArray()['member'];
        $this->assertNotEmpty($members);

        $first = $members[0];

        // 1. Partial filter: analysis.identifier
        if (!empty($first['analysis']['identifier'])) {
            $identifier = $first['analysis']['identifier'];
            $partial = substr($identifier, 0, min(3, strlen($identifier)));
            $resp = $this->apiRequest($client, 'GET', '/api/data/analyses/absolute_dating?analysis.identifier='.urlencode($partial));
            $this->assertSame(200, $resp->getStatusCode());
            $this->assertNotEmpty($resp->toArray()['member']);
        }

        // 2. Unaccented filter: analysis.laboratory & analysis.responsible
        if (!empty($first['analysis']['laboratory'])) {
            $lab = $first['analysis']['laboratory'];
            $resp = $this->apiRequest($client, 'GET', '/api/data/analyses/absolute_dating?analysis.laboratory='.urlencode($lab));
            $this->assertSame(200, $resp->getStatusCode());
            $this->assertNotEmpty($resp->toArray()['member']);
        }

        if (!empty($first['analysis']['responsible'])) {
            $respPerson = $first['analysis']['responsible'];
            $resp = $this->apiRequest($client, 'GET', '/api/data/analyses/absolute_dating?analysis.responsible='.urlencode($respPerson));
            $this->assertSame(200, $resp->getStatusCode());
            $this->assertNotEmpty($resp->toArray()['member']);
        }

        // 3. Exact & Array filter: analysis.type.value
        if (!empty($first['analysis']['type']['value'])) {
            $typeVal = $first['analysis']['type']['value'];
            $resp = $this->apiRequest($client, 'GET', '/api/data/analyses/absolute_dating?analysis.type.value='.urlencode($typeVal));
            $this->assertSame(200, $resp->getStatusCode());
            $this->assertNotEmpty($resp->toArray()['member']);

            $arrayResp = $this->apiRequest($client, 'GET', '/api/data/analyses/absolute_dating?analysis.type.value[]='.urlencode($typeVal));
            $this->assertSame(200, $arrayResp->getStatusCode());
            $this->assertNotEmpty($arrayResp->toArray()['member']);
        }

        // 4. Exact & Range filter: analysis.year
        if (!empty($first['analysis']['year'])) {
            $year = $first['analysis']['year'];
            $resp = $this->apiRequest($client, 'GET', sprintf('/api/data/analyses/absolute_dating?analysis.year[gte]=%d&analysis.year[lte]=%d', $year - 1, $year + 1));
            $this->assertSame(200, $resp->getStatusCode());
            $this->assertNotEmpty($resp->toArray()['member']);

            $respBetween = $this->apiRequest($client, 'GET', sprintf('/api/data/analyses/absolute_dating?analysis.year[between]=%d..%d', $year - 1, $year + 1));
            $this->assertSame(200, $respBetween->getStatusCode());
            $this->assertNotEmpty($respBetween->toArray()['member']);
        }

        // 5. IRI filter: stratigraphicUnit & stratigraphicUnit.site
        $suIri = $first['stratigraphicUnit']['@id'] ?? $first['stratigraphicUnit'];
        if ($suIri) {
            $resp = $this->apiRequest($client, 'GET', '/api/data/analyses/absolute_dating?stratigraphicUnit='.urlencode($suIri));
            $this->assertSame(200, $resp->getStatusCode());
            $this->assertNotEmpty($resp->toArray()['member']);

            $arrayResp = $this->apiRequest($client, 'GET', '/api/data/analyses/absolute_dating?stratigraphicUnit[]='.urlencode($suIri));
            $this->assertSame(200, $arrayResp->getStatusCode());
            $this->assertNotEmpty($arrayResp->toArray()['member']);
        }

        $siteIri = $first['stratigraphicUnit']['site']['@id'] ?? ($first['stratigraphicUnit']['site'] ?? null);
        if ($siteIri) {
            $resp = $this->apiRequest($client, 'GET', '/api/data/analyses/absolute_dating?stratigraphicUnit.site='.urlencode($siteIri));
            $this->assertSame(200, $resp->getStatusCode());
            $this->assertNotEmpty($resp->toArray()['member']);

            $arrayResp = $this->apiRequest($client, 'GET', '/api/data/analyses/absolute_dating?stratigraphicUnit.site[]='.urlencode($siteIri));
            $this->assertSame(200, $arrayResp->getStatusCode());
            $this->assertNotEmpty($arrayResp->toArray()['member']);
        }

        // 6. Range filters: datingLower, datingUpper, error, uncalibratedDating
        if (isset($first['datingLower'])) {
            $dl = $first['datingLower'];
            $resp = $this->apiRequest($client, 'GET', sprintf('/api/data/analyses/absolute_dating?datingLower[gte]=%d&datingLower[lte]=%d', $dl - 10, $dl + 10));
            $this->assertSame(200, $resp->getStatusCode());
            $this->assertNotEmpty($resp->toArray()['member']);
        }

        if (isset($first['datingUpper'])) {
            $du = $first['datingUpper'];
            $resp = $this->apiRequest($client, 'GET', sprintf('/api/data/analyses/absolute_dating?datingUpper[gte]=%d&datingUpper[lte]=%d', $du - 10, $du + 10));
            $this->assertSame(200, $resp->getStatusCode());
            $this->assertNotEmpty($resp->toArray()['member']);
        }

        if (isset($first['error'])) {
            $err = $first['error'];
            $resp = $this->apiRequest($client, 'GET', sprintf('/api/data/analyses/absolute_dating?error=%d', $err));
            $this->assertSame(200, $resp->getStatusCode());
            $this->assertNotEmpty($resp->toArray()['member']);
        }

        if (isset($first['uncalibratedDating'])) {
            $ud = $first['uncalibratedDating'];
            $resp = $this->apiRequest($client, 'GET', sprintf('/api/data/analyses/absolute_dating?uncalibratedDating[gte]=%d&uncalibratedDating[lte]=%d', $ud - 10, $ud + 10));
            $this->assertSame(200, $resp->getStatusCode());
            $this->assertNotEmpty($resp->toArray()['member']);
        }

        // 7. Exists filter: exists[probability]
        $respExistsTrue = $this->apiRequest($client, 'GET', '/api/data/analyses/absolute_dating?exists[probability]=true');
        $this->assertSame(200, $respExistsTrue->getStatusCode());
        $existsTrueMembers = $respExistsTrue->toArray()['member'];
        $this->assertNotEmpty($existsTrueMembers);
        foreach ($existsTrueMembers as $item) {
            $this->assertNotNull($item['probability'] ?? null);
        }

        $respExistsFalse = $this->apiRequest($client, 'GET', '/api/data/analyses/absolute_dating?exists[probability]=false');
        $this->assertSame(200, $respExistsFalse->getStatusCode());
        $existsFalseMembers = $respExistsFalse->toArray()['member'];
        $this->assertNotEmpty($existsFalseMembers);
        foreach ($existsFalseMembers as $item) {
            $this->assertNull($item['probability'] ?? null);
        }

        // 8. Probability filter
        $probItem = $existsTrueMembers[0] ?? null;
        if ($probItem && isset($probItem['probability'])) {
            $prob = $probItem['probability'];
            $probResp = $this->apiRequest($client, 'GET', '/api/data/analyses/absolute_dating?probability='.urlencode((string) $prob));
            $this->assertSame(200, $probResp->getStatusCode());
            $this->assertNotEmpty($probResp->toArray()['member']);
        }
    }

    public function testProbabilityQueryParameterSupportsDecimalFilteringAndSorting(): void
    {
        $client = self::createClient();
        $connection = self::getContainer()->get('doctrine')->getConnection();
        $analysisId = (int) $connection->fetchOne(
            'SELECT analysis_id FROM vw_abs_dating_analyses WHERE probability IS NOT NULL GROUP BY analysis_id HAVING COUNT(DISTINCT probability) >= 2 ORDER BY analysis_id LIMIT 1',
        );

        $this->assertGreaterThan(0, $analysisId, 'Expected a fixture analysis with at least two distinct probabilities.');

        $routes = [
            ['/api/data/analyses/absolute_dating', null],
            [sprintf('/api/data/analyses/%d/absolute_dating', $analysisId), $analysisId],
        ];

        foreach ($routes as [$path, $scopedAnalysisId]) {
            $scopeSql = null === $scopedAnalysisId ? '' : ' AND analysis_id = ?';
            $scopeParameters = null === $scopedAnalysisId ? [] : [$scopedAnalysisId];
            $probabilities = $connection->fetchFirstColumn(
                'SELECT DISTINCT probability FROM vw_abs_dating_analyses WHERE probability IS NOT NULL'.$scopeSql.' ORDER BY probability',
                $scopeParameters,
            );
            $this->assertGreaterThanOrEqual(2, count($probabilities));

            $firstProbability = (string) $probabilities[0];
            $secondProbability = (string) $probabilities[1];

            $this->assertProbabilityQueryMatchesDatabase(
                $client,
                $path,
                'probability='.rawurlencode($firstProbability),
                'probability = CAST(? AS NUMERIC)',
                [$firstProbability],
                $scopedAnalysisId,
            );

            $this->assertProbabilityQueryMatchesDatabase(
                $client,
                $path,
                'probability%5B%5D='.rawurlencode($firstProbability).'&probability%5B%5D='.rawurlencode($secondProbability),
                'probability IN (CAST(? AS NUMERIC), CAST(? AS NUMERIC))',
                [$firstProbability, $secondProbability],
                $scopedAnalysisId,
            );

            $this->assertProbabilityQueryMatchesDatabase(
                $client,
                $path,
                'probability%5Bgte%5D='.rawurlencode($firstProbability).'&probability%5Blte%5D='.rawurlencode($secondProbability),
                'probability >= CAST(? AS NUMERIC) AND probability <= CAST(? AS NUMERIC)',
                [$firstProbability, $secondProbability],
                $scopedAnalysisId,
            );
        }

        foreach (['asc', 'desc'] as $direction) {
            $expectedProbabilities = array_map(
                'strval',
                $connection->fetchFirstColumn(sprintf(
                    'SELECT probability FROM (SELECT DISTINCT ON (id) id, probability FROM vw_abs_dating_analyses WHERE probability IS NOT NULL ORDER BY id) unique_rows ORDER BY probability %s',
                    strtoupper($direction),
                )),
            );
            $response = $this->apiRequest(
                $client,
                'GET',
                '/api/data/analyses/absolute_dating?itemsPerPage=100&exists%5Bprobability%5D=true&order%5Bprobability%5D='.$direction,
            );

            $this->assertSame(200, $response->getStatusCode());
            $actualProbabilities = array_map('strval', array_column($response->toArray()['member'], 'probability'));
            $this->assertSame($expectedProbabilities, $actualProbabilities, sprintf('Unexpected numeric probability ordering (%s).', $direction));
        }
    }

    private function assertProbabilityQueryMatchesDatabase(
        Client $client,
        string $path,
        string $query,
        string $predicate,
        array $parameters,
        ?int $analysisId,
    ): void {
        $response = $this->apiRequest($client, 'GET', $path.'?itemsPerPage=100&'.$query);
        $this->assertSame(200, $response->getStatusCode());

        $scopeSql = null === $analysisId ? '' : ' AND analysis_id = ?';
        $expectedParameters = null === $analysisId ? $parameters : [...$parameters, $analysisId];
        $expectedIds = array_map(
            'intval',
            self::getContainer()->get('doctrine')->getConnection()->fetchFirstColumn(
                'SELECT DISTINCT id FROM vw_abs_dating_analyses WHERE '.$predicate.$scopeSql.' ORDER BY id',
                $expectedParameters,
            ),
        );
        $actualIds = array_map('intval', array_column($response->toArray()['member'], 'id'));
        sort($expectedIds);
        sort($actualIds);

        $this->assertSame($expectedIds, $actualIds, sprintf('Unexpected results for query `%s` on `%s`.', $query, $path));
    }

    public function testOrderParameters(): void
    {
        $client = self::createClient();

        $ascResponse = $this->apiRequest($client, 'GET', '/api/data/analyses/absolute_dating?order[id]=asc');
        $this->assertSame(200, $ascResponse->getStatusCode());
        $ascMembers = $ascResponse->toArray()['member'] ?? [];
        $this->assertNotEmpty($ascMembers);

        $descResponse = $this->apiRequest($client, 'GET', '/api/data/analyses/absolute_dating?order[id]=desc');
        $this->assertSame(200, $descResponse->getStatusCode());
        $descMembers = $descResponse->toArray()['member'] ?? [];
        $this->assertNotEmpty($descMembers);

        $this->assertLessThanOrEqual($ascMembers[1]['id'] ?? $ascMembers[0]['id'], $ascMembers[0]['id']);
        $this->assertGreaterThanOrEqual($descMembers[1]['id'] ?? $descMembers[0]['id'], $descMembers[0]['id']);

        $orderFields = [
            'analysis.identifier',
            'analysis.laboratory',
            'analysis.responsible',
            'analysis.status',
            'analysis.type.value',
            'analysis.year',
            'calibrationCurve',
            'datingLower',
            'datingUpper',
            'error',
            'probability',
            'resourceLabel',
            'stratigraphicUnit.codeView.code',
            'stratigraphicUnit.site.code',
            'uncalibratedDating',
        ];

        foreach ($orderFields as $field) {
            $resp = $this->apiRequest($client, 'GET', '/api/data/analyses/absolute_dating?order['.$field.']=asc');
            $this->assertSame(200, $resp->getStatusCode(), sprintf('Failed sorting by %s', $field));
        }
    }
}
