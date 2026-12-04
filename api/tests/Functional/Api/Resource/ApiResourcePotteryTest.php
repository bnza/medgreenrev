<?php

namespace App\Tests\Functional\Api\Resource;

use App\Tests\Functional\AbstractApiTestCase;

class ApiResourcePotteryTest extends AbstractApiTestCase
{
    use AnalysisJoinDeleteTestTrait;

    public function testPostCreatesPotterySuccess(): void
    {
        $client = self::createClient();
        $token = $this->getUserToken($client, 'user_pot');

        $site = $this->apiRequest($client, 'GET', '/api/data/archaeological_sites?code=SE');
        $site = $site->toArray()['member'][0];

        $response = $this->apiRequest($client, 'GET', "/api/data/stratigraphic_units?site={$site['@id']}");
        $su = $response->toArray()['member'][0];

        $this->assertNotEmpty($su, 'Fixture stratigraphic unit should exist');

        $functionalForms = $this->getVocabulary(['pottery', 'functional_forms']);

        $payload = [
            'inventory' => 'test.'.uniqid(),
            'stratigraphicUnit' => $su['@id'],
            'functionalForm' => $functionalForms[0]['@id'],
            'notes' => 'Test notes',
        ];

        $response = $this->apiRequest($client, 'POST', '/api/data/potteries', [
            'token' => $token,
            'json' => $payload,
        ]);

        $this->assertSame(201, $response->getStatusCode());
        $createdData = $response->toArray();
        $this->assertEquals($payload['inventory'], $createdData['inventory']);
        $this->assertEquals($payload['notes'], $createdData['notes']);
        $this->assertEquals($payload['functionalForm'], $createdData['functionalForm']['@id']);
        $this->assertEquals($payload['stratigraphicUnit'], $createdData['stratigraphicUnit']['@id']);
    }

    public function testPostCreatesPotteryIsDeniedIfMissingSitePrivileges(): void
    {
        $client = self::createClient();
        $token = $this->getUserToken($client, 'user_pot');

        $site = $this->apiRequest($client, 'GET', '/api/data/archaeological_sites?code=TO');
        $site = $site->toArray()['member'][0];

        $response = $this->apiRequest($client, 'GET', "/api/data/stratigraphic_units?site={$site['@id']}");
        $su = $response->toArray()['member'][0];

        $this->assertNotEmpty($su, 'Fixture stratigraphic unit should exist');

        $functionalForms = $this->getVocabulary(['pottery', 'functional_forms']);

        $payload = [
            'inventory' => 'test.'.uniqid(),
            'stratigraphicUnit' => $su['@id'],
            'functionalForm' => $functionalForms[0]['@id'],
            'notes' => 'Test notes',
        ];

        $response = $this->apiRequest($client, 'POST', '/api/data/potteries', [
            'token' => $token,
            'json' => $payload,
        ]);

        $this->assertSame(403, $response->getStatusCode());
    }

    public function testPostCreatesPotteryIsDeniedIfMissingSpecialistRole(): void
    {
        $client = self::createClient();
        $token = $this->getUserToken($client, 'user_base');

        $site = $this->apiRequest($client, 'GET', '/api/data/archaeological_sites?code=TO');
        $site = $site->toArray()['member'][0];

        $response = $this->apiRequest($client, 'GET', "/api/data/stratigraphic_units?site={$site['@id']}");
        $su = $response->toArray()['member'][0];

        $this->assertNotEmpty($su, 'Fixture stratigraphic unit should exist');

        $functionalForms = $this->getVocabulary(['pottery', 'functional_forms']);

        $payload = [
            'inventory' => 'test.'.uniqid(),
            'stratigraphicUnit' => $su['@id'],
            'functionalForm' => $functionalForms[0]['@id'],
            'notes' => 'Test notes',
        ];

        $response = $this->apiRequest($client, 'POST', '/api/data/potteries', [
            'token' => $token,
            'json' => $payload,
        ]);

        $this->assertSame(403, $response->getStatusCode());
    }

    public function testPotteryCreateDecorationsAreCreatedAndPatchedCorrectly(): void
    {
        $client = self::createClient();
        $token = $this->getUserToken($client, 'user_pot');

        $site = $this->apiRequest($client, 'GET', '/api/data/archaeological_sites?code=SE');
        $site = $site->toArray()['member'][0];

        $response = $this->apiRequest($client, 'GET', "/api/data/stratigraphic_units?site={$site['@id']}");
        $su = $response->toArray()['member'][0];

        $functionalForms = $this->getVocabulary(['pottery', 'functional_forms']);
        $decorations = $this->getVocabulary(['pottery', 'decorations']);

        $payload = [
            'inventory' => 'test.decorations.'.uniqid(),
            'stratigraphicUnit' => $su['@id'],
            'functionalForm' => $functionalForms[0]['@id'],
            'decorations' => [
                $decorations[0]['@id'],
                $decorations[1]['@id'],
            ],
        ];

        $potteryResponse = $this->apiRequest($client, 'POST', '/api/data/potteries', [
            'token' => $token,
            'json' => $payload,
        ]);

        $this->assertSame(201, $potteryResponse->getStatusCode());
        $potteryData = $potteryResponse->toArray();
        $this->assertArrayHasKey('decorations', $potteryData);
        $this->assertCount(2, $potteryData['decorations']);
        $this->assertSame($decorations[0]['@id'], $potteryData['decorations'][0]['@id']);
        $this->assertSame($decorations[1]['@id'], $potteryData['decorations'][1]['@id']);

        $potteryResponse = $this->apiRequest($client, 'PATCH', $potteryData['@id'], [
            'token' => $token,
            'json' => [
                'decorations' => [
                    $decorations[0]['@id'],
                    $decorations[2]['@id'],
                    $decorations[3]['@id'],
                ],
            ],
        ]);

        $this->assertSame(200, $potteryResponse->getStatusCode());
        $potteryData = $potteryResponse->toArray();
        $this->assertArrayHasKey('decorations', $potteryData);
        $this->assertCount(3, $potteryData['decorations']);
        $this->assertSame($decorations[0]['@id'], $potteryData['decorations'][0]['@id']);
        $this->assertSame($decorations[2]['@id'], $potteryData['decorations'][1]['@id']);
        $this->assertSame($decorations[3]['@id'], $potteryData['decorations'][2]['@id']);
    }

    public function testPostCreatesPotteryDuplicateInventoryReturnsUnprocessableEntity(): void
    {
        $client = self::createClient();
        $token = $this->getUserToken($client, 'user_pot');

        $site = $this->apiRequest($client, 'GET', '/api/data/archaeological_sites?code=SE');
        $site = $site->toArray()['member'][0];

        $response = $this->apiRequest($client, 'GET', "/api/data/stratigraphic_units?site={$site['@id']}");
        $su = $response->toArray()['member'][0];

        $functionalForms = $this->getVocabulary(['pottery', 'functional_forms']);

        $inventory = 'duplicate.'.uniqid();

        $payload = [
            'inventory' => $inventory,
            'stratigraphicUnit' => $su['@id'],
            'functionalForm' => $functionalForms[0]['@id'],
        ];

        // First creation succeeds
        $this->apiRequest($client, 'POST', '/api/data/potteries', [
            'token' => $token,
            'json' => $payload,
        ]);
        $this->assertResponseIsSuccessful();

        // Second creation with same inventory and same SU (same site) fails
        $response = $this->apiRequest($client, 'POST', '/api/data/potteries', [
            'token' => $token,
            'json' => $payload,
        ]);

        $this->assertSame(422, $response->getStatusCode());
        $data = $response->toArray(false);
        $this->assertArrayHasKey('violations', $data);
        $this->assertStringContainsString('unique', $data['violations'][0]['message']);
    }

    public function testDeletePotteryIsBlockedWhenReferencedByAnalysisJoin(): void
    {
        $this->assertDeleteIsBlockedByAnalysisJoin(
            joinCollectionPaths: ['/api/data/analyses/potteries'],
            expectedShortClassNames: ['AnalysisPottery'],
        );
    }

    public function testGetCollectionReturnsPotteries(): void
    {
        $client = self::createClient();

        $response = $this->apiRequest($client, 'GET', '/api/data/potteries');
        $this->assertSame(200, $response->getStatusCode());
        $data = $response->toArray();
        $this->assertIsArray($data['member']);
        $this->assertNotEmpty($data['member']);

        $firstItem = $data['member'][0];
        $this->assertArrayHasKey('id', $firstItem);
        $this->assertArrayHasKey('inventory', $firstItem);
        $this->assertArrayHasKey('stratigraphicUnit', $firstItem);
    }

    public function testGetItemReturnsPottery(): void
    {
        $client = self::createClient();

        $response = $this->apiRequest($client, 'GET', '/api/data/potteries');
        $this->assertSame(200, $response->getStatusCode());
        $items = $response->toArray()['member'];
        $this->assertNotEmpty($items);

        $itemId = $items[0]['id'];
        $itemResponse = $this->apiRequest($client, 'GET', "/api/data/potteries/$itemId");
        $this->assertSame(200, $itemResponse->getStatusCode());
        $itemData = $itemResponse->toArray();
        $this->assertSame($itemId, $itemData['id']);
        $this->assertSame($items[0]['inventory'], $itemData['inventory']);
    }

    public function testGetCollectionCsvExport(): void
    {
        $client = self::createClient();

        $response = $this->apiRequest($client, 'GET', '/api/data/potteries', [
            'headers' => ['Accept' => 'text/csv'],
        ]);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringContainsString('text/csv', $response->getHeaders()['content-type'][0]);
        $content = $response->getContent();
        $this->assertNotEmpty($content);
        $this->assertStringContainsString('Id,', $content);
    }

    public function testGetCollectionFilteredByInventory(): void
    {
        $client = self::createClient();

        $response = $this->apiRequest($client, 'GET', '/api/data/potteries');
        $items = $response->toArray()['member'];
        $this->assertNotEmpty($items);

        $inventory = $items[0]['inventory'];
        $filteredResponse = $this->apiRequest($client, 'GET', '/api/data/potteries', [
            'query' => ['inventory' => $inventory],
        ]);

        $this->assertSame(200, $filteredResponse->getStatusCode());
        $filteredItems = $filteredResponse->toArray()['member'];
        $this->assertNotEmpty($filteredItems);
        foreach ($filteredItems as $item) {
            $this->assertStringContainsStringIgnoringCase($inventory, $item['inventory']);
        }
    }

    public function testGetCollectionFilteredByStratigraphicUnit(): void
    {
        $client = self::createClient();

        $response = $this->apiRequest($client, 'GET', '/api/data/potteries');
        $items = $response->toArray()['member'];
        $this->assertNotEmpty($items);

        $suIri = $items[0]['stratigraphicUnit']['@id'];
        $filteredResponse = $this->apiRequest($client, 'GET', '/api/data/potteries', [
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

        $response = $this->apiRequest($client, 'GET', '/api/data/potteries');
        $items = $response->toArray()['member'];
        $this->assertNotEmpty($items);

        $siteIri = $items[0]['stratigraphicUnit']['site']['@id'];
        $filteredResponse = $this->apiRequest($client, 'GET', '/api/data/potteries', [
            'query' => ['stratigraphicUnit.site' => $siteIri],
        ]);

        $this->assertSame(200, $filteredResponse->getStatusCode());
        $filteredItems = $filteredResponse->toArray()['member'];
        $this->assertNotEmpty($filteredItems);
        foreach ($filteredItems as $item) {
            $this->assertSame($siteIri, $item['stratigraphicUnit']['site']['@id']);
        }
    }

    public function testGetCollectionFilteredByChronologyRange(): void
    {
        $client = self::createClient();

        $response = $this->apiRequest($client, 'GET', '/api/data/potteries', [
            'query' => [
                'chronologyLower[gte]' => 500,
                'chronologyUpper[lte]' => 1200,
            ],
        ]);

        $this->assertSame(200, $response->getStatusCode());
        $filteredItems = $response->toArray()['member'];
        $this->assertNotEmpty($filteredItems);
        foreach ($filteredItems as $item) {
            if (isset($item['chronologyLower'])) {
                $this->assertGreaterThanOrEqual(500, $item['chronologyLower']);
            }
            if (isset($item['chronologyUpper'])) {
                $this->assertLessThanOrEqual(1200, $item['chronologyUpper']);
            }
        }
    }

    public function testGetCollectionFilteredByCulturalContext(): void
    {
        $client = self::createClient();

        $response = $this->apiRequest($client, 'GET', '/api/data/potteries');
        $items = $response->toArray()['member'];
        $itemWithContext = null;
        foreach ($items as $item) {
            if (!empty($item['culturalContext'])) {
                $itemWithContext = $item;
                break;
            }
        }
        $this->assertNotNull($itemWithContext);

        $contextIri = is_array($itemWithContext['culturalContext']) ? $itemWithContext['culturalContext']['@id'] : $itemWithContext['culturalContext'];
        $filteredResponse = $this->apiRequest($client, 'GET', '/api/data/potteries', [
            'query' => ['culturalContext' => $contextIri],
        ]);

        $this->assertSame(200, $filteredResponse->getStatusCode());
        $filteredItems = $filteredResponse->toArray()['member'];
        $this->assertNotEmpty($filteredItems);
        foreach ($filteredItems as $item) {
            $itemContextIri = is_array($item['culturalContext']) ? $item['culturalContext']['@id'] : $item['culturalContext'];
            $this->assertSame($contextIri, $itemContextIri);
        }
    }

    public function testGetCollectionOrdered(): void
    {
        $client = self::createClient();

        $responseAsc = $this->apiRequest($client, 'GET', '/api/data/potteries', [
            'query' => ['order[id]' => 'ASC'],
        ]);
        $this->assertSame(200, $responseAsc->getStatusCode());
        $itemsAsc = $responseAsc->toArray()['member'];

        $responseDesc = $this->apiRequest($client, 'GET', '/api/data/potteries', [
            'query' => ['order[id]' => 'DESC'],
        ]);
        $this->assertSame(200, $responseDesc->getStatusCode());
        $itemsDesc = $responseDesc->toArray()['member'];

        if (count($itemsAsc) > 1) {
            $this->assertLessThan($itemsDesc[0]['id'], $itemsAsc[0]['id']);
        }
    }

    public function testSubresourceCollections(): void
    {
        $client = self::createClient();

        $response = $this->apiRequest($client, 'GET', '/api/data/potteries');
        $items = $response->toArray()['member'];
        $this->assertNotEmpty($items);

        $suIri = is_array($items[0]['stratigraphicUnit']) ? $items[0]['stratigraphicUnit']['@id'] : $items[0]['stratigraphicUnit'];
        $suId = basename($suIri);

        $suCollectionResponse = $this->apiRequest($client, 'GET', "/api/data/stratigraphic_units/$suId/potteries");
        $this->assertSame(200, $suCollectionResponse->getStatusCode());
        $suItems = $suCollectionResponse->toArray()['member'];
        $this->assertNotEmpty($suItems);
        foreach ($suItems as $item) {
            $itemSuIri = is_array($item['stratigraphicUnit']) ? $item['stratigraphicUnit']['@id'] : $item['stratigraphicUnit'];
            $this->assertSame($suIri, $itemSuIri);
        }

        $siteIri = is_array($items[0]['stratigraphicUnit']) && isset($items[0]['stratigraphicUnit']['site'])
            ? (is_array($items[0]['stratigraphicUnit']['site']) ? $items[0]['stratigraphicUnit']['site']['@id'] : $items[0]['stratigraphicUnit']['site'])
            : null;

        if (!$siteIri) {
            $suResponse = $this->apiRequest($client, 'GET', $suIri);
            $suData = $suResponse->toArray();
            $siteIri = is_array($suData['site']) ? $suData['site']['@id'] : $suData['site'];
        }

        $siteId = basename($siteIri);
        $siteCollectionResponse = $this->apiRequest($client, 'GET', "/api/data/archaeological_sites/$siteId/potteries");
        $this->assertSame(200, $siteCollectionResponse->getStatusCode());
        $siteItems = $siteCollectionResponse->toArray()['member'];
        $this->assertNotEmpty($siteItems);
    }
}
