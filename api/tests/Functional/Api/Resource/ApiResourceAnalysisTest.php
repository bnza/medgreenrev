<?php

namespace App\Tests\Functional\Api\Resource;

use App\Tests\Functional\AbstractApiTestCase;

class ApiResourceAnalysisTest extends AbstractApiTestCase
{
    use AnalysisJoinDeleteTestTrait;

    public function testPostGetCollectionWholeAclReturnsFalseForUnauthenticatedUser(): void
    {
        $client = self::createClient();

        $collectionResponse = $this->apiRequest($client, 'GET', '/api/data/analyses');
        $collection = $collectionResponse->toArray();
        $this->arrayHasKey('_acl', $collection);
        $this->assertFalse($collection['_acl']['canCreate']);
    }

    public function testPostGetCollectionWholeAclReturnsTrueForAdminUser(): void
    {
        $client = self::createClient();
        $token = $this->getUserToken($client, 'user_admin');

        $collectionResponse = $this->apiRequest($client, 'GET', '/api/data/analyses', ['token' => $token]);
        $collection = $collectionResponse->toArray();
        $this->arrayHasKey('_acl', $collection);
        $this->assertTrue($collection['_acl']['canCreate']);
    }

    public function testPostGetCollectionWholeAclReturnsTrueForMaterialAnalystUser(): void
    {
        $client = self::createClient();
        $token = $this->getUserToken($client, 'user_mat');

        $collectionResponse = $this->apiRequest($client, 'GET', '/api/data/analyses', ['token' => $token]);
        $collection = $collectionResponse->toArray();
        $this->arrayHasKey('_acl', $collection);
        $this->assertTrue($collection['_acl']['canCreate']);
    }

    public function testPostGetCollectionWholeAclReturnsTrueForSpecialistUser(): void
    {
        $client = self::createClient();
        $token = $this->getUserToken($client, 'user_pot');

        $collectionResponse = $this->apiRequest($client, 'GET', '/api/data/analyses', ['token' => $token]);
        $collection = $collectionResponse->toArray();
        $this->arrayHasKey('_acl', $collection);
        $this->assertTrue($collection['_acl']['canCreate']);
    }

    public function testPostGetCollectionWholeAclReturnsFalseForNonSpecialistUser(): void
    {
        $client = self::createClient();
        $token = $this->getUserToken($client, 'user_base');

        $collectionResponse = $this->apiRequest($client, 'GET', '/api/data/analyses', ['token' => $token]);
        $collection = $collectionResponse->toArray();
        $this->arrayHasKey('_acl', $collection);
        $this->assertFalse($collection['_acl']['canCreate']);
    }

    public function testDeleteAnalysisIsBlockedWhenReferencedByAnalysisJoin(): void
    {
        $this->assertDeleteIsBlockedByAnalysisJoin(
            joinCollectionPaths: [
                '/api/data/analyses/botany/charcoals',
                '/api/data/analyses/botany/seeds',
                '/api/data/analyses/context/botanies',
                '/api/data/analyses/context/zoos',
                '/api/data/analyses/individuals',
                '/api/data/analyses/potteries',
                '/api/data/analyses/samples',
                '/api/data/analyses/sample/botanies',
                '/api/data/analyses/sample/microstratigraphies',
                '/api/data/analyses/sediment_core/depths',
                '/api/data/analyses/sediment_core/depth_botanies',
                '/api/data/analyses/site/anthropologies',
                '/api/data/analyses/zoo/bones',
                '/api/data/analyses/zoo/tooths',
            ],
            expectedShortClassNames: [
                'AnalysisBotanyCharcoal',
                'AnalysisBotanySeed',
                'AnalysisContextBotany',
                'AnalysisContextZoo',
                'AnalysisIndividual',
                'AnalysisPottery',
                'AnalysisSample',
                'AnalysisSampleBotany',
                'AnalysisSampleMicrostratigraphy',
                'AnalysisSedimentCoreDepth',
                'AnalysisSedimentCoreDepthBotany',
                'AnalysisSiteAnthropology',
                'AnalysisZooBone',
                'AnalysisZooTooth',
            ],
            targetSide: 'analysis'
        );
    }

    public function testGetItemAndCsvExport(): void
    {
        $client = self::createClient();

        $collectionResponse = $this->apiRequest($client, 'GET', '/api/data/analyses');
        $this->assertSame(200, $collectionResponse->getStatusCode());
        $members = $collectionResponse->toArray()['member'];
        $this->assertNotEmpty($members);

        $first = $members[0];
        $itemResponse = $this->apiRequest($client, 'GET', $first['@id']);
        $this->assertSame(200, $itemResponse->getStatusCode());
        $item = $itemResponse->toArray();
        $this->assertSame($first['id'], $item['id']);
        $this->assertSame($first['identifier'], $item['identifier']);

        $csvResponse = $this->apiRequest($client, 'GET', '/api/data/analyses', [
            'headers' => ['Accept' => 'text/csv'],
        ]);
        $this->assertSame(200, $csvResponse->getStatusCode());
        $headers = array_change_key_case($csvResponse->getHeaders(false), CASE_LOWER);
        $this->assertStringStartsWith('text/csv', strtolower($headers['content-type'][0]));
    }

    public function testAnalysisFilteringParameters(): void
    {
        $client = self::createClient();

        $collectionResponse = $this->apiRequest($client, 'GET', '/api/data/analyses');
        $this->assertSame(200, $collectionResponse->getStatusCode());
        $members = $collectionResponse->toArray()['member'];
        $this->assertNotEmpty($members);

        $first = $members[0];

        // 1. Partial string: identifier
        if (!empty($first['identifier'])) {
            $partial = substr($first['identifier'], 0, min(3, strlen($first['identifier'])));
            $resp = $this->apiRequest($client, 'GET', '/api/data/analyses?identifier='.urlencode($partial));
            $this->assertSame(200, $resp->getStatusCode());
            $this->assertNotEmpty($resp->toArray()['member']);
        }

        // 2. Partial string: laboratory
        if (!empty($first['laboratory'])) {
            $partial = substr($first['laboratory'], 0, min(3, strlen($first['laboratory'])));
            $resp = $this->apiRequest($client, 'GET', '/api/data/analyses?laboratory='.urlencode($partial));
            $this->assertSame(200, $resp->getStatusCode());
            $this->assertNotEmpty($resp->toArray()['member']);
        }

        // 3. Partial string: responsible
        if (!empty($first['responsible'])) {
            $partial = substr($first['responsible'], 0, min(3, strlen($first['responsible'])));
            $resp = $this->apiRequest($client, 'GET', '/api/data/analyses?responsible='.urlencode($partial));
            $this->assertSame(200, $resp->getStatusCode());
            $this->assertNotEmpty($resp->toArray()['member']);
        }

        // 4. Exact integer & array: status
        $status = $first['status'];
        $resp = $this->apiRequest($client, 'GET', '/api/data/analyses?status='.$status);
        $this->assertSame(200, $resp->getStatusCode());
        $this->assertNotEmpty($resp->toArray()['member']);

        $respArray = $this->apiRequest($client, 'GET', '/api/data/analyses?status[]='.$status);
        $this->assertSame(200, $respArray->getStatusCode());
        $this->assertNotEmpty($respArray->toArray()['member']);

        // 5. IRI, exact string & array: type, type.code, type.group
        $typeIri = $first['type']['@id'] ?? $first['type'];
        $resp = $this->apiRequest($client, 'GET', '/api/data/analyses?type='.urlencode($typeIri));
        $this->assertSame(200, $resp->getStatusCode());
        $this->assertNotEmpty($resp->toArray()['member']);

        $respArray = $this->apiRequest($client, 'GET', '/api/data/analyses?type[]='.urlencode($typeIri));
        $this->assertSame(200, $respArray->getStatusCode());
        $this->assertNotEmpty($respArray->toArray()['member']);

        if (!empty($first['type']['code'])) {
            $code = $first['type']['code'];
            $resp = $this->apiRequest($client, 'GET', '/api/data/analyses?type.code='.urlencode($code));
            $this->assertSame(200, $resp->getStatusCode());
            $this->assertNotEmpty($resp->toArray()['member']);

            $respArray = $this->apiRequest($client, 'GET', '/api/data/analyses?type.code[]='.urlencode($code));
            $this->assertSame(200, $respArray->getStatusCode());
            $this->assertNotEmpty($respArray->toArray()['member']);
        }

        if (!empty($first['type']['group'])) {
            $group = $first['type']['group'];
            $resp = $this->apiRequest($client, 'GET', '/api/data/analyses?type.group='.urlencode($group));
            $this->assertSame(200, $resp->getStatusCode());
            $this->assertNotEmpty($resp->toArray()['member']);

            $respArray = $this->apiRequest($client, 'GET', '/api/data/analyses?type.group[]='.urlencode($group));
            $this->assertSame(200, $respArray->getStatusCode());
            $this->assertNotEmpty($respArray->toArray()['member']);
        }

        // 6. Integer range & array: year
        $year = $first['year'];
        $resp = $this->apiRequest($client, 'GET', sprintf('/api/data/analyses?year[gte]=%d&year[lte]=%d', $year - 1, $year + 1));
        $this->assertSame(200, $resp->getStatusCode());
        $this->assertNotEmpty($resp->toArray()['member']);

        $resp = $this->apiRequest($client, 'GET', sprintf('/api/data/analyses?year[between]=%d..%d', $year - 1, $year + 1));
        $this->assertSame(200, $resp->getStatusCode());
        $this->assertNotEmpty($resp->toArray()['member']);

        $respArray = $this->apiRequest($client, 'GET', sprintf('/api/data/analyses?year[]=%d', $year));
        $this->assertSame(200, $respArray->getStatusCode());
        $this->assertNotEmpty($respArray->toArray()['member']);

        // 7. Unaccented: summary
        if (!empty($first['summary'])) {
            $resp = $this->apiRequest($client, 'GET', '/api/data/analyses?summary='.urlencode($first['summary']));
            $this->assertSame(200, $resp->getStatusCode());
            $this->assertNotEmpty($resp->toArray()['member']);
        }

        // 8. Exists filters: laboratory, responsible, summary, mediaObjects
        foreach (['laboratory', 'responsible', 'summary', 'mediaObjects'] as $existsProperty) {
            $respTrue = $this->apiRequest($client, 'GET', sprintf('/api/data/analyses?exists[%s]=true', $existsProperty));
            $this->assertSame(200, $respTrue->getStatusCode());

            $respFalse = $this->apiRequest($client, 'GET', sprintf('/api/data/analyses?exists[%s]=false', $existsProperty));
            $this->assertSame(200, $respFalse->getStatusCode());
        }

        // 9. Search filter: search (analysis_code_search)
        $resp = $this->apiRequest($client, 'GET', '/api/data/analyses?search=C14');
        $this->assertSame(200, $resp->getStatusCode());
    }

    public function testAnalysisMediaObjectSubresourceFiltering(): void
    {
        $client = self::createClient();

        // Check mediaObjects.mediaObject parameters
        $resp = $this->apiRequest($client, 'GET', '/api/data/analyses?exists[mediaObjects.mediaObject.description]=true');
        $this->assertSame(200, $resp->getStatusCode());

        $resp = $this->apiRequest($client, 'GET', '/api/data/analyses?exists[mediaObjects.mediaObject.description]=false');
        $this->assertSame(200, $resp->getStatusCode());

        $resp = $this->apiRequest($client, 'GET', '/api/data/analyses?mediaObjects.mediaObject.public=true');
        $this->assertSame(200, $resp->getStatusCode());

        $resp = $this->apiRequest($client, 'GET', '/api/data/analyses?mediaObjects.mediaObject.size[gte]=0');
        $this->assertSame(200, $resp->getStatusCode());
    }

    public function testAnalysisOrderingParameters(): void
    {
        $client = self::createClient();

        $orderFields = [
            'codeView.code',
            'createdBy.email',
            'id',
            'identifier',
            'laboratory',
            'responsible',
            'status',
            'summary',
            'type.value',
            'year',
        ];

        foreach ($orderFields as $field) {
            $resp = $this->apiRequest($client, 'GET', '/api/data/analyses?order['.$field.']=asc');
            $this->assertSame(200, $resp->getStatusCode(), sprintf('Failed sorting by %s', $field));

            $resp = $this->apiRequest($client, 'GET', '/api/data/analyses?order['.$field.']=desc');
            $this->assertSame(200, $resp->getStatusCode(), sprintf('Failed sorting by %s DESC', $field));
        }
    }
}
