<?php

namespace App\Tests\Functional\Api\Resource;

use ApiPlatform\Test\Client;
use App\Tests\Functional\AbstractApiTestCase;

class ApiResourceSampleTest extends AbstractApiTestCase
{
    use AnalysisJoinDeleteTestTrait;

    public function testGetCollectionReturnsSamples(): void
    {
        $client = self::createClient();

        $response = $this->apiRequest($client, 'GET', '/api/data/samples');
        $this->assertSame(200, $response->getStatusCode());
        $data = $response->toArray();
        $this->assertIsArray($data['member']);
        $this->assertNotEmpty($data['member']);

        // Check structure of first item
        $firstItem = $data['member'][0];
        $this->assertArrayHasKey('id', $firstItem);
        $this->assertArrayHasKey('site', $firstItem);
        $this->assertArrayHasKey('type', $firstItem);
        $this->assertArrayHasKey('number', $firstItem);
    }

    public function testPostCreatesSample(): void
    {
        $client = self::createClient();
        $token = $this->getUserToken($client, 'user_admin');

        $site = $this->getFixtureSites(['code' => 'ME'])[0];
        $su = $this->getFixtureStratigraphicUnits(['site' => $site['@id']])[0];
        $type = $this->getFixtureSampleTypes()[0];

        // Prepare payload with valid data
        $payload = [
            'site' => $site['@id'],
            'type' => $type['@id'],
            'year' => 2025,
            'number' => random_int(9000, 9999),
            'description' => 'Test description',
            'stratigraphicUnit' => $su['@id'],
        ];

        $response = $this->apiRequest($client, 'POST', '/api/data/samples', [
            'token' => $token,
            'json' => $payload,
        ]);

        $this->assertSame(201, $response->getStatusCode());
        $createdData = $response->toArray();
        $this->assertArrayHasKey('id', $createdData);
        $this->assertEquals($payload['site'], $createdData['site']['@id']);
        $this->assertEquals($payload['type'], $createdData['type']['@id']);
        $this->assertEquals($payload['year'], $createdData['year']);
        $this->assertEquals($payload['number'], $createdData['number']);
    }

    public function testGetItemReturnsSample(): void
    {
        $client = self::createClient();

        $newSample = $this->createSample($client, 'user_admin');
        $createdId = $newSample['id'];

        $response = $this->apiRequest($client, 'GET', "/api/data/samples/$createdId");
        $this->assertSame(200, $response->getStatusCode());
        $data = $response->toArray();
        $this->assertEquals($createdId, $data['id']);
        foreach (['description'] as $field) {
            $this->assertEquals($newSample[$field], $data[$field]);
        }
    }

    public function testPatchUpdatesSample(): void
    {
        $client = self::createClient();

        $newSample = $this->createSample($client, 'user_admin');
        $createdId = $newSample['id'];
        $newDescription = 'Updated sample description '.uniqid();

        $token = $this->getUserToken($client, 'user_admin');

        // PATCH
        $responsePatch = $this->apiRequest($client, 'PATCH', "/api/data/samples/$createdId", [
            'token' => $token,
            'json' => ['description' => $newDescription],
        ]);
        $this->assertSame(200, $responsePatch->getStatusCode());
        $patchedData = $responsePatch->toArray();
        $this->assertEquals($newDescription, $patchedData['description']);
    }

    public function testDeleteRemovesSample(): void
    {
        $client = self::createClient();
        $newSample = $this->createSample($client, 'user_admin');

        $createdId = $newSample['id'];
        $token = $this->getUserToken($client, 'user_admin');

        // DELETE
        $responseDelete = $this->apiRequest($client, 'DELETE', "/api/data/samples/$createdId", [
            'token' => $token,
        ]);
        $this->assertSame(204, $responseDelete->getStatusCode());

        // Confirm deletion
        $responseGet = $this->apiRequest($client, 'GET', "/api/data/samples/$createdId");
        $this->assertSame(404, $responseGet->getStatusCode());
    }

    public function testPostValidationFailsWithMissingSite(): void
    {
        $client = self::createClient();
        $token = $this->getUserToken($client, 'user_admin');

        $type = $this->getFixtureSampleTypes()[0];

        $payload = [
            'type' => $type['@id'],
            'year' => 2025,
            'number' => 1,
            'description' => 'Test description',
        ];

        $response = $this->apiRequest($client, 'POST', '/api/data/samples', [
            'token' => $token,
            'json' => $payload,
        ]);

        $this->assertSame(422, $response->getStatusCode());
        $data = $response->toArray(false);
        $this->assertArrayHasKey('violations', $data);
        $this->assertGreaterThan(0, count($data['violations']));

        // Check that site validation failed
        $siteViolation = array_filter($data['violations'], fn ($violation) => 'site' === $violation['propertyPath']);
        $this->assertNotEmpty($siteViolation);
    }

    public function testPostValidationFailsWithMissingType(): void
    {
        $client = self::createClient();
        $token = $this->getUserToken($client, 'user_admin');
        $site = $this->getFixtureSites(['code' => 'ME'])[0];

        $payload = [
            'site' => $site['@id'],
            'year' => 2025,
            'number' => 1,
            'description' => 'Test description',
        ];

        $response = $this->apiRequest($client, 'POST', '/api/data/samples', [
            'token' => $token,
            'json' => $payload,
        ]);

        $this->assertSame(422, $response->getStatusCode());
        $data = $response->toArray(false);
        $this->assertArrayHasKey('violations', $data);
        $this->assertGreaterThan(0, count($data['violations']));

        // Check that type validation failed
        $typeViolation = array_filter($data['violations'], fn ($violation) => 'type' === $violation['propertyPath']);
        $this->assertNotEmpty($typeViolation);
    }

    public function testPostValidationFailsWithMissingNumber(): void
    {
        $client = self::createClient();
        $token = $this->getUserToken($client, 'user_admin');
        $site = $this->getFixtureSites(['code' => 'ME'])[0];
        $type = $this->getFixtureSampleTypes()[0];

        $payload = [
            'site' => $site['@id'],
            'type' => $type['@id'],
            'year' => 2025,
            'description' => 'Test description',
        ];

        $response = $this->apiRequest($client, 'POST', '/api/data/samples', [
            'token' => $token,
            'json' => $payload,
        ]);

        $this->assertSame(422, $response->getStatusCode());
        $data = $response->toArray(false);
        $this->assertArrayHasKey('violations', $data);
        $this->assertGreaterThan(0, count($data['violations']));

        // Check that number validation failed
        $numberViolation = array_filter($data['violations'], fn ($violation) => 'number' === $violation['propertyPath']);
        $this->assertNotEmpty($numberViolation);
    }

    public function testDeleteSampleIsBlockedWhenReferencedByAnalysisJoin(): void
    {
        $this->assertDeleteIsBlockedByAnalysisJoin(
            joinCollectionPaths: [
                '/api/data/analyses/samples',
                '/api/data/analyses/sample/botanies',
                '/api/data/analyses/samples/microstratigraphy',
            ],
            expectedShortClassNames: [
                'AnalysisSample',
                'AnalysisSampleBotany',
                'AnalysisSampleMicrostratigraphy',
            ],
        );
    }

    public function testGetCollectionCsvExport(): void
    {
        $client = self::createClient();

        $response = $this->apiRequest($client, 'GET', '/api/data/samples', [
            'headers' => ['Accept' => 'text/csv'],
        ]);
        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringStartsWith('text/csv', $response->getHeaders()['content-type'][0]);
        $this->assertNotEmpty($response->getContent());

        $site = $this->getFixtureSites(['code' => 'ME'])[0];
        $responseSub = $this->apiRequest($client, 'GET', "/api/data/archaeological_sites/{$site['id']}/samples", [
            'headers' => ['Accept' => 'text/csv'],
        ]);
        $this->assertSame(200, $responseSub->getStatusCode());
        $this->assertStringStartsWith('text/csv', $responseSub->getHeaders()['content-type'][0]);
    }

    public function testGetCollectionFilteredBySiteAndType(): void
    {
        $client = self::createClient();

        $response = $this->apiRequest($client, 'GET', '/api/data/samples');
        $items = $response->toArray()['member'];
        $this->assertNotEmpty($items);

        $siteIri = $items[0]['site']['@id'];
        $filteredResponse = $this->apiRequest($client, 'GET', '/api/data/samples', [
            'query' => ['site' => $siteIri],
        ]);
        $this->assertSame(200, $filteredResponse->getStatusCode());
        $filteredItems = $filteredResponse->toArray()['member'];
        $this->assertNotEmpty($filteredItems);
        foreach ($filteredItems as $item) {
            $this->assertSame($siteIri, $item['site']['@id']);
        }

        $typeIri = $items[0]['type']['@id'];
        $filteredTypeResponse = $this->apiRequest($client, 'GET', '/api/data/samples?type[]='.urlencode($typeIri));
        $this->assertSame(200, $filteredTypeResponse->getStatusCode());
        $filteredTypeItems = $filteredTypeResponse->toArray()['member'];
        $this->assertNotEmpty($filteredTypeItems);
        foreach ($filteredTypeItems as $item) {
            $this->assertSame($typeIri, $item['type']['@id']);
        }
    }

    public function testGetCollectionFilteredByNumberAndYearRange(): void
    {
        $client = self::createClient();

        $response = $this->apiRequest($client, 'GET', '/api/data/samples', [
            'query' => [
                'year[gte]' => 2000,
                'number[gte]' => 1,
            ],
        ]);
        $this->assertSame(200, $response->getStatusCode());
        $items = $response->toArray()['member'];
        $this->assertNotEmpty($items);
        foreach ($items as $item) {
            $this->assertGreaterThanOrEqual(2000, $item['year']);
            $this->assertGreaterThanOrEqual(1, $item['number']);
        }
    }

    public function testGetCollectionFilteredByDescriptionAndExists(): void
    {
        $client = self::createClient();

        $response = $this->apiRequest($client, 'GET', '/api/data/samples', [
            'query' => ['exists[description]' => 'true'],
        ]);
        $this->assertSame(200, $response->getStatusCode());
        $items = $response->toArray()['member'];
        $this->assertNotEmpty($items);
        foreach ($items as $item) {
            $this->assertNotEmpty($item['description']);
        }
    }

    public function testGetCollectionFilteredByStratigraphicUnitSubresource(): void
    {
        $client = self::createClient();

        $site = $this->getFixtureSites(['code' => 'ME'])[0];
        $filteredResponse = $this->apiRequest($client, 'GET', '/api/data/samples', [
            'query' => ['sampleStratigraphicUnits.stratigraphicUnit.site' => $site['@id']],
        ]);
        $this->assertSame(200, $filteredResponse->getStatusCode());
        $filteredItems = $filteredResponse->toArray()['member'];
        $this->assertNotEmpty($filteredItems);
    }

    public function testGetCollectionOrdered(): void
    {
        $client = self::createClient();

        $responseAsc = $this->apiRequest($client, 'GET', '/api/data/samples', [
            'query' => ['order[id]' => 'ASC'],
        ]);
        $this->assertSame(200, $responseAsc->getStatusCode());
        $itemsAsc = $responseAsc->toArray()['member'];

        $responseDesc = $this->apiRequest($client, 'GET', '/api/data/samples', [
            'query' => ['order[id]' => 'DESC'],
        ]);
        $this->assertSame(200, $responseDesc->getStatusCode());
        $itemsDesc = $responseDesc->toArray()['member'];

        if (count($itemsAsc) > 1) {
            $this->assertLessThan($itemsAsc[count($itemsAsc) - 1]['id'], $itemsAsc[0]['id']);
        }
        if (count($itemsDesc) > 1) {
            $this->assertGreaterThan($itemsDesc[count($itemsDesc) - 1]['id'], $itemsDesc[0]['id']);
        }
    }

    public function testGetCollectionSubresourceByArchaeologicalSite(): void
    {
        $client = self::createClient();

        $site = $this->getFixtureSites(['code' => 'ME'])[0];
        $response = $this->apiRequest($client, 'GET', "/api/data/archaeological_sites/{$site['id']}/samples");
        $this->assertSame(200, $response->getStatusCode());
        $items = $response->toArray()['member'];
        $this->assertNotEmpty($items);
        foreach ($items as $item) {
            $this->assertSame($site['@id'], $item['site']['@id']);
        }
    }

    protected function getFixtureSampleTypes(array $queryParams = []): array
    {
        $client = self::createClient();
        $response = $this->apiRequest($client, 'GET', '/api/vocabulary/sample/types', [
            'query' => $queryParams,
        ]);
        $this->assertSame(200, $response->getStatusCode());

        return $response->toArray()['member'];
    }

    private function createSample(Client $client, string $username = 'user_admin', array $payload = [], bool $test = true): array
    {
        $token = $this->getUserToken($client, $username);
        $originalPayload = [...$payload];

        if (!array_key_exists('site', $payload)) {
            $payload['site'] = $this->getFixtureSites(['code' => 'ME'])[0]['@id'];
        }
        if (!array_key_exists('type', $payload)) {
            $payload['type'] = $this->getFixtureSampleTypes()[0]['@id'];
        }
        if (!array_key_exists('year', $payload)) {
            $payload['year'] = 2025;
        }
        if (!array_key_exists('number', $payload)) {
            $payload['number'] = random_int(9000, 9999);
        }
        if (!array_key_exists('description', $payload)) {
            $payload['description'] = 'Test description '.uniqid();
        }
        if (!array_key_exists('stratigraphicUnit', $payload)) {
            $payload['stratigraphicUnit'] = $this->getFixtureStratigraphicUnits(['site' => $payload['site']])[0]['@id'];
        }

        $response = $this->apiRequest($client, 'POST', '/api/data/samples', [
            'token' => $token,
            'json' => $payload,
        ]);
        $this->assertSame(201, $response->getStatusCode());
        $createdData = $response->toArray();

        if ($test) {
            $this->assertArrayHasKey('id', $createdData);
            if (array_key_exists('site', $originalPayload)) {
                $this->assertEquals($originalPayload['site'], $createdData['site']['@id']);
            }
            if (array_key_exists('type', $originalPayload)) {
                $this->assertEquals($originalPayload['type'], $createdData['type']['@id']);
            }
            foreach (['description'] as $field) {
                if (array_key_exists($field, $originalPayload)) {
                    $this->assertEquals($originalPayload[$field], $createdData[$field]);
                }
            }
        }

        return $createdData;
    }
}
