<?php

namespace App\Tests\Functional\Api\Resource;

use App\Tests\Functional\AbstractApiTestCase;

class ApiResourceIndividualTest extends AbstractApiTestCase
{
    use AnalysisJoinDeleteTestTrait;

    public function testPostCreatesIndividualSuccess(): void
    {
        $client = self::createClient();
        $token = $this->getUserToken($client, 'user_ant');

        $site = $this->apiRequest($client, 'GET', '/api/data/archaeological_sites?code=TO');
        $site = $site->toArray()['member'][0];

        $response = $this->apiRequest($client, 'GET', "/api/data/stratigraphic_units?site={$site['@id']}");
        $su = $response->toArray()['member'][0];

        $this->assertNotEmpty($su, 'Fixture stratigraphic unit should exist');

        $ages = $this->getVocabulary(['individual', 'age']);
        $sexes = $this->getVocabulary(['individual', 'sex']);

        $payload = [
            'identifier' => 'test.'.uniqid(),
            'stratigraphicUnit' => $su['@id'],
            'age' => $ages[0]['@id'],
            'sex' => $sexes[1]['@id'],
            'notes' => 'Test notes',
        ];

        $response = $this->apiRequest($client, 'POST', '/api/data/individuals', [
            'token' => $token,
            'json' => $payload,
        ]);

        $this->assertSame(201, $response->getStatusCode());
        $createdData = $response->toArray();
        $this->assertEquals($payload['identifier'], $createdData['identifier']);
        $this->assertEquals($payload['notes'], $createdData['notes']);
        $this->assertEquals($payload['age'], $createdData['age']);
        $this->assertEquals($payload['sex'], $createdData['sex']);
        $this->assertEquals($payload['stratigraphicUnit'], $createdData['stratigraphicUnit']['@id']);
    }

    public function testPostCreatesIndividualIsDeniedIfMissingSitePrivileges(): void
    {
        $client = self::createClient();
        $token = $this->getUserToken($client, 'user_ant');

        // TO site is usually restricted for user_ant if it follows the same pattern as user_pot
        $site = $this->apiRequest($client, 'GET', '/api/data/archaeological_sites?code=SE');
        $site = $site->toArray()['member'][0];

        $response = $this->apiRequest($client, 'GET', "/api/data/stratigraphic_units?site={$site['@id']}");
        $su = $response->toArray()['member'][0];

        $this->assertNotEmpty($su, 'Fixture stratigraphic unit should exist');

        $ages = $this->getVocabulary(['individual', 'age']);
        $sexes = $this->getVocabulary(['individual', 'sex']);

        $payload = [
            'identifier' => 'test.'.uniqid(),
            'stratigraphicUnit' => $su['@id'],
            'age' => $ages[0]['@id'],
            'sex' => $sexes[1]['@id'],
            'notes' => 'Test notes',
        ];

        $response = $this->apiRequest($client, 'POST', '/api/data/individuals', [
            'token' => $token,
            'json' => $payload,
        ]);

        $this->assertSame(403, $response->getStatusCode());
    }

    public function testPostCreatesIndividualIsDeniedIfMissingSpecialistRole(): void
    {
        $client = self::createClient();
        $token = $this->getUserToken($client, 'user_base');

        $site = $this->apiRequest($client, 'GET', '/api/data/archaeological_sites?code=TO');
        $site = $site->toArray()['member'][0];

        $response = $this->apiRequest($client, 'GET', "/api/data/stratigraphic_units?site={$site['@id']}");
        $su = $response->toArray()['member'][0];

        $this->assertNotEmpty($su, 'Fixture stratigraphic unit should exist');

        $ages = $this->getVocabulary(['individual', 'age']);
        $sexes = $this->getVocabulary(['individual', 'sex']);

        $payload = [
            'identifier' => 'test.'.uniqid(),
            'stratigraphicUnit' => $su['@id'],
            'age' => $ages[0]['@id'],
            'sex' => $sexes[1]['@id'],
            'notes' => 'Test notes',
        ];

        $response = $this->apiRequest($client, 'POST', '/api/data/individuals', [
            'token' => $token,
            'json' => $payload,
        ]);

        $this->assertSame(403, $response->getStatusCode());
    }

    public function testPostCreatesIndividualDuplicateIdentifierReturnsUnprocessableEntity(): void
    {
        $client = self::createClient();
        $token = $this->getUserToken($client, 'user_ant');

        $site = $this->apiRequest($client, 'GET', '/api/data/archaeological_sites?code=TO');
        $site = $site->toArray()['member'][0];

        $response = $this->apiRequest($client, 'GET', "/api/data/stratigraphic_units?site={$site['@id']}");
        $su = $response->toArray()['member'][0];

        $ages = $this->getVocabulary(['individual', 'age']);

        $identifier = 'duplicate.'.uniqid();

        $payload = [
            'identifier' => $identifier,
            'stratigraphicUnit' => $su['@id'],
            'age' => $ages[0]['@id'],
        ];

        // First creation succeeds
        $this->apiRequest($client, 'POST', '/api/data/individuals', [
            'token' => $token,
            'json' => $payload,
        ]);
        $this->assertResponseIsSuccessful();

        // Second creation with same identifier and same SU (same site) fails
        $response = $this->apiRequest($client, 'POST', '/api/data/individuals', [
            'token' => $token,
            'json' => $payload,
        ]);

        $this->assertSame(422, $response->getStatusCode());
        $data = $response->toArray(false);
        $this->assertArrayHasKey('violations', $data);
        $this->assertStringContainsString('unique', $data['violations'][0]['message']);
    }

    public function testDeleteIndividualIsBlockedWhenReferencedByAnalysisJoin(): void
    {
        $this->assertDeleteIsBlockedByAnalysisJoin(
            joinCollectionPaths: ['/api/data/analyses/individuals'],
            expectedShortClassNames: ['AnalysisIndividual'],
        );
    }

    public function testGetCollectionReturnsIndividuals(): void
    {
        $client = self::createClient();

        $response = $this->apiRequest($client, 'GET', '/api/data/individuals');
        $this->assertSame(200, $response->getStatusCode());
        $data = $response->toArray();
        $this->assertIsArray($data['member']);
        $this->assertNotEmpty($data['member']);

        $firstItem = $data['member'][0];
        $this->assertArrayHasKey('id', $firstItem);
        $this->assertArrayHasKey('identifier', $firstItem);
        $this->assertArrayHasKey('stratigraphicUnit', $firstItem);
    }

    public function testGetItemReturnsIndividual(): void
    {
        $client = self::createClient();

        $response = $this->apiRequest($client, 'GET', '/api/data/individuals');
        $this->assertSame(200, $response->getStatusCode());
        $items = $response->toArray()['member'];
        $this->assertNotEmpty($items);

        $itemId = $items[0]['id'];
        $itemResponse = $this->apiRequest($client, 'GET', "/api/data/individuals/$itemId");
        $this->assertSame(200, $itemResponse->getStatusCode());
        $itemData = $itemResponse->toArray();
        $this->assertSame($itemId, $itemData['id']);
        $this->assertSame($items[0]['identifier'], $itemData['identifier']);
    }

    public function testGetCollectionCsvExport(): void
    {
        $client = self::createClient();

        $response = $this->apiRequest($client, 'GET', '/api/data/individuals', [
            'headers' => ['Accept' => 'text/csv'],
        ]);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringContainsString('text/csv', $response->getHeaders()['content-type'][0]);
        $content = $response->getContent();
        $this->assertNotEmpty($content);
        $this->assertStringContainsString('Id,', $content);
    }

    public function testGetCollectionFilteredByIdentifier(): void
    {
        $client = self::createClient();

        $response = $this->apiRequest($client, 'GET', '/api/data/individuals');
        $items = $response->toArray()['member'];
        $this->assertNotEmpty($items);

        $identifier = $items[0]['identifier'];
        $filteredResponse = $this->apiRequest($client, 'GET', '/api/data/individuals', [
            'query' => ['identifier' => $identifier],
        ]);

        $this->assertSame(200, $filteredResponse->getStatusCode());
        $filteredItems = $filteredResponse->toArray()['member'];
        $this->assertNotEmpty($filteredItems);
        foreach ($filteredItems as $item) {
            $this->assertStringContainsStringIgnoringCase($identifier, $item['identifier']);
        }
    }

    public function testGetCollectionFilteredByStratigraphicUnit(): void
    {
        $client = self::createClient();

        $response = $this->apiRequest($client, 'GET', '/api/data/individuals');
        $items = $response->toArray()['member'];
        $this->assertNotEmpty($items);

        $suIri = $items[0]['stratigraphicUnit']['@id'];
        $filteredResponse = $this->apiRequest($client, 'GET', '/api/data/individuals', [
            'query' => ['stratigraphicUnit' => $suIri],
        ]);

        $this->assertSame(200, $filteredResponse->getStatusCode());
        $filteredItems = $filteredResponse->toArray()['member'];
        $this->assertNotEmpty($filteredItems);
        foreach ($filteredItems as $item) {
            $this->assertSame($suIri, $item['stratigraphicUnit']['@id']);
        }
    }

    public function testGetCollectionFilteredByStratigraphicUnitSubresource(): void
    {
        $client = self::createClient();

        $response = $this->apiRequest($client, 'GET', '/api/data/individuals');
        $items = $response->toArray()['member'];
        $this->assertNotEmpty($items);

        $siteIri = $items[0]['stratigraphicUnit']['site']['@id'];
        $filteredResponse = $this->apiRequest($client, 'GET', '/api/data/individuals', [
            'query' => ['stratigraphicUnit.site' => $siteIri],
        ]);

        $this->assertSame(200, $filteredResponse->getStatusCode());
        $filteredItems = $filteredResponse->toArray()['member'];
        $this->assertNotEmpty($filteredItems);
        foreach ($filteredItems as $item) {
            $this->assertSame($siteIri, $item['stratigraphicUnit']['site']['@id']);
        }
    }

    public function testGetCollectionOrdered(): void
    {
        $client = self::createClient();

        $responseAsc = $this->apiRequest($client, 'GET', '/api/data/individuals', [
            'query' => ['order[id]' => 'ASC'],
        ]);
        $this->assertSame(200, $responseAsc->getStatusCode());
        $itemsAsc = $responseAsc->toArray()['member'];

        $responseDesc = $this->apiRequest($client, 'GET', '/api/data/individuals', [
            'query' => ['order[id]' => 'DESC'],
        ]);
        $this->assertSame(200, $responseDesc->getStatusCode());
        $itemsDesc = $responseDesc->toArray()['member'];

        if (count($itemsAsc) > 1) {
            $this->assertLessThan($itemsDesc[0]['id'], $itemsAsc[0]['id']);
        }
    }

    public function testGetSubresourceStratigraphicUnitsIndividuals(): void
    {
        $client = self::createClient();

        $response = $this->apiRequest($client, 'GET', '/api/data/individuals');
        $items = $response->toArray()['member'];
        $this->assertNotEmpty($items);

        $suIri = $items[0]['stratigraphicUnit']['@id'];
        $suId = basename($suIri);
        $subresourceResponse = $this->apiRequest($client, 'GET', "/api/data/stratigraphic_units/$suId/individuals");
        $this->assertSame(200, $subresourceResponse->getStatusCode());
        $subresourceItems = $subresourceResponse->toArray()['member'];
        $this->assertNotEmpty($subresourceItems);
        foreach ($subresourceItems as $item) {
            $this->assertSame($suIri, $item['stratigraphicUnit']['@id']);
        }
    }

    public function testGetSubresourceArchaeologicalSitesIndividuals(): void
    {
        $client = self::createClient();

        $response = $this->apiRequest($client, 'GET', '/api/data/individuals');
        $items = $response->toArray()['member'];
        $this->assertNotEmpty($items);

        $siteIri = $items[0]['stratigraphicUnit']['site']['@id'];
        $siteId = basename($siteIri);
        $subresourceResponse = $this->apiRequest($client, 'GET', "/api/data/archaeological_sites/$siteId/individuals");
        $this->assertSame(200, $subresourceResponse->getStatusCode());
        $subresourceItems = $subresourceResponse->toArray()['member'];
        $this->assertNotEmpty($subresourceItems);
        foreach ($subresourceItems as $item) {
            $this->assertSame($siteIri, $item['stratigraphicUnit']['site']['@id']);
        }
    }
}
