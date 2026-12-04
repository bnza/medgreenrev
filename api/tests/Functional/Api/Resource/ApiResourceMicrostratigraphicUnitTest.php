<?php

namespace App\Tests\Functional\Api\Resource;

use App\Tests\Functional\AbstractApiTestCase;

class ApiResourceMicrostratigraphicUnitTest extends AbstractApiTestCase
{
    public function testItemGet(): void
    {
        $client = self::createClient();

        $response = $this->apiRequest($client, 'GET', '/api/data/microstratigraphic_units');
        $this->assertSame(200, $response->getStatusCode());
        $items = $response->toArray()['member'];
        $this->assertNotEmpty($items);

        $itemId = $items[0]['id'];
        $itemResponse = $this->apiRequest($client, 'GET', "/api/data/microstratigraphic_units/$itemId");
        $this->assertSame(200, $itemResponse->getStatusCode());
        $itemData = $itemResponse->toArray();
        $this->assertSame($itemId, $itemData['id']);
        $this->assertSame($items[0]['identifier'], $itemData['identifier']);
    }

    public function testGetCollectionCsvExport(): void
    {
        $client = self::createClient();

        $response = $this->apiRequest($client, 'GET', '/api/data/microstratigraphic_units', [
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

        $response = $this->apiRequest($client, 'GET', '/api/data/microstratigraphic_units');
        $items = $response->toArray()['member'];
        $this->assertNotEmpty($items);

        $identifier = $items[0]['identifier'];
        $filteredResponse = $this->apiRequest($client, 'GET', '/api/data/microstratigraphic_units', [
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

        $response = $this->apiRequest($client, 'GET', '/api/data/microstratigraphic_units');
        $items = $response->toArray()['member'];
        $this->assertNotEmpty($items);

        $suIri = $items[0]['stratigraphicUnit']['@id'];
        $filteredResponse = $this->apiRequest($client, 'GET', '/api/data/microstratigraphic_units', [
            'query' => ['stratigraphicUnit' => $suIri],
        ]);

        $this->assertSame(200, $filteredResponse->getStatusCode());
        $filteredItems = $filteredResponse->toArray()['member'];
        $this->assertNotEmpty($filteredItems);
        foreach ($filteredItems as $item) {
            $this->assertSame($suIri, $item['stratigraphicUnit']['@id']);
        }

        // Test array filtering
        $arrayResponse = $this->apiRequest($client, 'GET', '/api/data/microstratigraphic_units', [
            'query' => ['stratigraphicUnit[]' => $suIri],
        ]);
        $this->assertSame(200, $arrayResponse->getStatusCode());
        $arrayItems = $arrayResponse->toArray()['member'];
        $this->assertNotEmpty($arrayItems);
    }

    public function testGetCollectionFilteredByStratigraphicUnitSubresource(): void
    {
        $client = self::createClient();

        $response = $this->apiRequest($client, 'GET', '/api/data/microstratigraphic_units');
        $items = $response->toArray()['member'];
        $this->assertNotEmpty($items);

        $siteIri = $items[0]['stratigraphicUnit']['site']['@id'];
        $filteredResponse = $this->apiRequest($client, 'GET', '/api/data/microstratigraphic_units', [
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

        $responseAsc = $this->apiRequest($client, 'GET', '/api/data/microstratigraphic_units', [
            'query' => ['order[id]' => 'ASC'],
        ]);
        $this->assertSame(200, $responseAsc->getStatusCode());
        $itemsAsc = $responseAsc->toArray()['member'];

        $responseDesc = $this->apiRequest($client, 'GET', '/api/data/microstratigraphic_units', [
            'query' => ['order[id]' => 'DESC'],
        ]);
        $this->assertSame(200, $responseDesc->getStatusCode());
        $itemsDesc = $responseDesc->toArray()['member'];

        if (count($itemsAsc) > 1) {
            $this->assertLessThan($itemsDesc[0]['id'], $itemsAsc[0]['id']);
        }
    }

    public function testGetSubresourceStratigraphicUnitsMicrostratigraphicUnits(): void
    {
        $client = self::createClient();

        $response = $this->apiRequest($client, 'GET', '/api/data/microstratigraphic_units');
        $items = $response->toArray()['member'];
        $this->assertNotEmpty($items);

        $suIri = $items[0]['stratigraphicUnit']['@id'];
        $suId = basename($suIri);
        $subresourceResponse = $this->apiRequest($client, 'GET', "/api/data/stratigraphic_units/$suId/microstratigraphic_units");
        $this->assertSame(200, $subresourceResponse->getStatusCode());
        $subresourceItems = $subresourceResponse->toArray()['member'];
        $this->assertNotEmpty($subresourceItems);
        foreach ($subresourceItems as $item) {
            $this->assertSame($suIri, $item['stratigraphicUnit']['@id']);
        }
    }

    public function testGetSubresourceArchaeologicalSitesMicrostratigraphicUnits(): void
    {
        $client = self::createClient();

        $response = $this->apiRequest($client, 'GET', '/api/data/microstratigraphic_units');
        $items = $response->toArray()['member'];
        $this->assertNotEmpty($items);

        $siteIri = $items[0]['stratigraphicUnit']['site']['@id'];
        $siteId = basename($siteIri);
        $subresourceResponse = $this->apiRequest($client, 'GET', "/api/data/archaeological_sites/$siteId/microstratigraphic_units");
        $this->assertSame(200, $subresourceResponse->getStatusCode());
        $subresourceItems = $subresourceResponse->toArray()['member'];
        $this->assertNotEmpty($subresourceItems);
        foreach ($subresourceItems as $item) {
            $this->assertSame($siteIri, $item['stratigraphicUnit']['site']['@id']);
        }
    }

    public function testGetCollectionReturnsStratigraphicUnits(): void
    {
        $client = self::createClient();

        // Retrieve the first sample with microstratigraphy analysis
        $response = $this->apiRequest($client, 'GET', '/api/data/analyses/samples/microstratigraphy');
        $this->assertSame(200, $response->getStatusCode());
        $data = $response->toArray();
        $this->assertIsArray($data['member']);
        $this->assertNotEmpty($data['member']);
        $sampleId = $data['member'][0]['subject']['id'];

        // Retrieve the MU's linked to the sample
        $response = $this->apiRequest($client, 'GET', "/api/data/samples/$sampleId/microstratigraphic_units");
        $this->assertSame(200, $response->getStatusCode());
        $data = $response->toArray();
        $this->assertIsArray($data['member']);
        $this->assertNotEmpty($data['member']);
        $mus = $data['member'];

        foreach ($mus as $mu) {
            // Check that the MU's stratigraphic unit is linked to the sample
            $suId = basename($mu['stratigraphicUnit']['@id']);
            $response = $this->apiRequest($client, 'GET', "/api/data/stratigraphic_units/$suId/samples");
            $this->assertSame(200, $response->getStatusCode());
            $data = $response->toArray();
            $this->assertIsArray($data['member']);
            $this->assertNotEmpty($data['member']);
            // MU's stratigraphic unit should be linked to the sample
            $this->assertTrue(
                array_any(
                    $data['member'],
                    fn ($item) => $item['sample']['id'] === $sampleId)
            );
        }
    }
}
