<?php

declare(strict_types=1);

namespace App\Tests\Functional\Api\Resource;

use App\Tests\Functional\AbstractApiTestCase;

class ApiResourceSamplingStratigraphicUnitTest extends AbstractApiTestCase
{
    public function testGetCollection(): void
    {
        $client = self::createClient();

        $response = $this->apiRequest($client, 'GET', '/api/data/sampling_stratigraphic_units');
        $this->assertResponseIsSuccessful();
        $data = $response->toArray();
        $this->assertArrayHasKey('member', $data);
        $this->assertNotEmpty($data['member']);
    }

    public function testGetItem(): void
    {
        $client = self::createClient();

        $response = $this->apiRequest($client, 'GET', '/api/data/sampling_stratigraphic_units');
        $this->assertResponseIsSuccessful();
        $data = $response->toArray();
        $this->assertNotEmpty($data['member']);

        $itemIri = $data['member'][0]['@id'];
        $itemResponse = $this->apiRequest($client, 'GET', $itemIri);
        $this->assertResponseIsSuccessful();
        $itemData = $itemResponse->toArray();
        $this->assertSame($itemIri, $itemData['@id']);
    }

    public function testGetCollectionCsvExport(): void
    {
        $client = self::createClient();

        $response = $this->apiRequest($client, 'GET', '/api/data/sampling_stratigraphic_units', [
            'headers' => ['Accept' => 'text/csv'],
        ]);
        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringStartsWith('text/csv', $response->getHeaders()['content-type'][0]);
        $this->assertNotEmpty($response->getContent());
    }

    public function testSubresourceCollection(): void
    {
        $client = self::createClient();

        // Get a sampling stratigraphic unit to find its site
        $response = $this->apiRequest($client, 'GET', '/api/data/sampling_stratigraphic_units');
        $this->assertResponseIsSuccessful();
        $data = $response->toArray();
        $this->assertNotEmpty($data['member']);

        $siteIri = $data['member'][0]['site']['@id'];
        $siteId = (int) basename($siteIri);

        $subResponse = $this->apiRequest($client, 'GET', '/api/data/sampling_sites/'.$siteId.'/stratigraphic_units');
        $this->assertResponseIsSuccessful();
        $subData = $subResponse->toArray();
        $this->assertArrayHasKey('member', $subData);
        $this->assertNotEmpty($subData['member']);
        foreach ($subData['member'] as $member) {
            $this->assertSame($siteIri, $member['site']['@id']);
        }
    }

    public function testCollectionFilters(): void
    {
        $client = self::createClient();

        $response = $this->apiRequest($client, 'GET', '/api/data/sampling_stratigraphic_units');
        $this->assertResponseIsSuccessful();
        $data = $response->toArray();
        $this->assertNotEmpty($data['member']);

        $item = $data['member'][0];
        $number = $item['number'];
        $siteIri = $item['site']['@id'];
        $description = $item['description'] ?? 'sediment';
        $interpretation = $item['interpretation'] ?? 'deposit';

        // Filter by site IRI
        $res = $this->apiRequest($client, 'GET', '/api/data/sampling_stratigraphic_units?site='.$siteIri);
        $this->assertResponseIsSuccessful();
        $this->assertGreaterThan(0, $res->toArray()['totalItems']);

        // Filter by site[] array
        $res = $this->apiRequest($client, 'GET', '/api/data/sampling_stratigraphic_units?site[]='.$siteIri);
        $this->assertResponseIsSuccessful();
        $this->assertGreaterThan(0, $res->toArray()['totalItems']);

        // Filter by number exact
        $res = $this->apiRequest($client, 'GET', '/api/data/sampling_stratigraphic_units?number='.$number);
        $this->assertResponseIsSuccessful();
        $this->assertGreaterThan(0, $res->toArray()['totalItems']);

        // Filter by number range
        $res = $this->apiRequest($client, 'GET', '/api/data/sampling_stratigraphic_units?number[gte]=1&number[lte]=1000');
        $this->assertResponseIsSuccessful();
        $this->assertGreaterThan(0, $res->toArray()['totalItems']);

        // Filter by number[] array
        $res = $this->apiRequest($client, 'GET', '/api/data/sampling_stratigraphic_units?number[]='.$number);
        $this->assertResponseIsSuccessful();
        $this->assertGreaterThan(0, $res->toArray()['totalItems']);

        // Filter by unaccented description
        $descKeyword = explode(' ', $description)[0];
        $res = $this->apiRequest($client, 'GET', '/api/data/sampling_stratigraphic_units?description='.$descKeyword);
        $this->assertResponseIsSuccessful();
        $this->assertGreaterThan(0, $res->toArray()['totalItems']);

        // Filter by unaccented interpretation
        $interpKeyword = explode(' ', $interpretation)[0];
        $res = $this->apiRequest($client, 'GET', '/api/data/sampling_stratigraphic_units?interpretation='.$interpKeyword);
        $this->assertResponseIsSuccessful();
        $this->assertGreaterThan(0, $res->toArray()['totalItems']);

        // Filter by exists
        $res = $this->apiRequest($client, 'GET', '/api/data/sampling_stratigraphic_units?exists[description]=true');
        $this->assertResponseIsSuccessful();

        $res = $this->apiRequest($client, 'GET', '/api/data/sampling_stratigraphic_units?exists[description]=false');
        $this->assertResponseIsSuccessful();

        $res = $this->apiRequest($client, 'GET', '/api/data/sampling_stratigraphic_units?exists[mediaObjects]=true');
        $this->assertResponseIsSuccessful();

        $res = $this->apiRequest($client, 'GET', '/api/data/sampling_stratigraphic_units?exists[mediaObjects]=false');
        $this->assertResponseIsSuccessful();

        $res = $this->apiRequest($client, 'GET', '/api/data/sampling_stratigraphic_units?exists[chronologyLower]=false');
        $this->assertResponseIsSuccessful();

        $res = $this->apiRequest($client, 'GET', '/api/data/sampling_stratigraphic_units?exists[chronologyUpper]=false');
        $this->assertResponseIsSuccessful();
    }

    public function testCollectionOrdering(): void
    {
        $client = self::createClient();

        $orderParams = [
            'order[id]=ASC',
            'order[number]=DESC',
            'order[codeView.code]=ASC',
            'order[site.code]=ASC',
            'order[chronologyLower]=ASC',
            'order[chronologyUpper]=DESC',
        ];

        foreach ($orderParams as $orderParam) {
            $response = $this->apiRequest($client, 'GET', '/api/data/sampling_stratigraphic_units?'.$orderParam);
            $this->assertResponseIsSuccessful();
            $this->assertArrayHasKey('member', $response->toArray());
        }
    }
}
