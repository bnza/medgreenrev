<?php

declare(strict_types=1);

namespace App\Tests\Functional\Api\Resource;

use App\Tests\Functional\AbstractApiTestCase;

class ApiResourceSedimentCoreTest extends AbstractApiTestCase
{
    public function testGetCollection(): void
    {
        $client = self::createClient();

        $response = $this->apiRequest($client, 'GET', '/api/data/sediment_cores');
        $this->assertResponseIsSuccessful();
        $data = $response->toArray();
        $this->assertArrayHasKey('member', $data);
        $this->assertNotEmpty($data['member']);
    }

    public function testGetItem(): void
    {
        $client = self::createClient();

        $response = $this->apiRequest($client, 'GET', '/api/data/sediment_cores');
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

        $response = $this->apiRequest($client, 'GET', '/api/data/sediment_cores', [
            'headers' => ['Accept' => 'text/csv'],
        ]);
        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringStartsWith('text/csv', $response->getHeaders()['content-type'][0]);
        $this->assertNotEmpty($response->getContent());
    }

    public function testSubresourceCollection(): void
    {
        $client = self::createClient();

        // Get a sediment core to find its site
        $response = $this->apiRequest($client, 'GET', '/api/data/sediment_cores');
        $this->assertResponseIsSuccessful();
        $data = $response->toArray();
        $this->assertNotEmpty($data['member']);

        $siteIri = $data['member'][0]['site']['@id'];
        $siteId = (int) basename($siteIri);

        $subResponse = $this->apiRequest($client, 'GET', '/api/data/sampling_sites/'.$siteId.'/sediment_cores');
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

        $response = $this->apiRequest($client, 'GET', '/api/data/sediment_cores');
        $this->assertResponseIsSuccessful();
        $data = $response->toArray();
        $this->assertNotEmpty($data['member']);

        $item = $data['member'][0];
        $year = $item['year'];
        $number = $item['number'];
        $siteIri = $item['site']['@id'];
        $description = $item['description'] ?? 'core';

        // Filter by site IRI
        $res = $this->apiRequest($client, 'GET', '/api/data/sediment_cores?site='.$siteIri);
        $this->assertResponseIsSuccessful();
        $this->assertGreaterThan(0, $res->toArray()['totalItems']);

        // Filter by site[] array
        $res = $this->apiRequest($client, 'GET', '/api/data/sediment_cores?site[]='.$siteIri);
        $this->assertResponseIsSuccessful();
        $this->assertGreaterThan(0, $res->toArray()['totalItems']);

        // Filter by year exact
        $res = $this->apiRequest($client, 'GET', '/api/data/sediment_cores?year='.$year);
        $this->assertResponseIsSuccessful();
        $this->assertGreaterThan(0, $res->toArray()['totalItems']);

        // Filter by year range
        $res = $this->apiRequest($client, 'GET', '/api/data/sediment_cores?year[gte]=2000&year[lte]=2100');
        $this->assertResponseIsSuccessful();
        $this->assertGreaterThan(0, $res->toArray()['totalItems']);

        // Filter by year[] array
        $res = $this->apiRequest($client, 'GET', '/api/data/sediment_cores?year[]='.$year);
        $this->assertResponseIsSuccessful();
        $this->assertGreaterThan(0, $res->toArray()['totalItems']);

        // Filter by number exact
        $res = $this->apiRequest($client, 'GET', '/api/data/sediment_cores?number='.$number);
        $this->assertResponseIsSuccessful();
        $this->assertGreaterThan(0, $res->toArray()['totalItems']);

        // Filter by number range
        $res = $this->apiRequest($client, 'GET', '/api/data/sediment_cores?number[gte]=1&number[lte]=1000');
        $this->assertResponseIsSuccessful();
        $this->assertGreaterThan(0, $res->toArray()['totalItems']);

        // Filter by number[] array
        $res = $this->apiRequest($client, 'GET', '/api/data/sediment_cores?number[]='.$number);
        $this->assertResponseIsSuccessful();
        $this->assertGreaterThan(0, $res->toArray()['totalItems']);

        // Filter by unaccented description
        $descKeyword = explode(' ', $description)[0];
        $res = $this->apiRequest($client, 'GET', '/api/data/sediment_cores?description='.$descKeyword);
        $this->assertResponseIsSuccessful();
        $this->assertGreaterThan(0, $res->toArray()['totalItems']);

        // Filter by exists
        $res = $this->apiRequest($client, 'GET', '/api/data/sediment_cores?exists[mediaObjects]=true');
        $this->assertResponseIsSuccessful();

        $res = $this->apiRequest($client, 'GET', '/api/data/sediment_cores?exists[mediaObjects]=false');
        $this->assertResponseIsSuccessful();
    }

    public function testCollectionOrdering(): void
    {
        $client = self::createClient();

        $orderFields = ['id', 'year', 'number', 'codeView.code', 'site.code'];
        foreach ($orderFields as $field) {
            $resAsc = $this->apiRequest($client, 'GET', '/api/data/sediment_cores?order['.$field.']=asc');
            $this->assertResponseIsSuccessful();

            $resDesc = $this->apiRequest($client, 'GET', '/api/data/sediment_cores?order['.$field.']=desc');
            $this->assertResponseIsSuccessful();
        }
    }
}
