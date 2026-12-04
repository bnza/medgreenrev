<?php

namespace App\Tests\Functional\Api\Resource;

use App\Tests\Functional\AbstractApiTestCase;

class ApiResourceAnalysisSubjectViewTest extends AbstractApiTestCase
{
    public function testGetCollection(): void
    {
        $client = self::createClient();

        $response = $this->apiRequest($client, 'GET', '/api/data/analysis_subjects');
        $this->assertSame(200, $response->getStatusCode());

        $data = $response->toArray();
        $this->assertIsArray($data['member'] ?? null, 'Expected collection "member" to be an array');
        $this->assertNotEmpty($data['member'], 'Expected collection to contain at least one item');

        $first = $data['member'][0];
        $this->assertArrayHasKey('@id', $first);
        $this->assertArrayHasKey('id', $first);
        $this->assertArrayHasKey('analysis', $first);
        $this->assertArrayHasKey('subjectId', $first);
        $this->assertArrayHasKey('joinResourceName', $first);
        $this->assertArrayHasKey('resourceName', $first);
        $this->assertStringContainsString('/api/data/analysis_subjects/', $first['@id']);
    }

    public function testGetItem(): void
    {
        $client = self::createClient();

        $collectionResponse = $this->apiRequest($client, 'GET', '/api/data/analysis_subjects');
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
        $this->assertSame($first['subjectId'], $item['subjectId']);
        $this->assertSame($first['joinResourceName'], $item['joinResourceName']);
        $this->assertSame($first['resourceName'], $item['resourceName']);
    }

    public function testGetSubresourceCollection(): void
    {
        $client = self::createClient();

        $collectionResponse = $this->apiRequest($client, 'GET', '/api/data/analysis_subjects');
        $this->assertSame(200, $collectionResponse->getStatusCode());
        $collection = $collectionResponse->toArray();
        $this->assertNotEmpty($collection['member']);

        $first = $collection['member'][0];
        $analysisIri = $first['analysis']['@id'] ?? $first['analysis'];
        $analysisId = (int) basename($analysisIri);

        $subresourceUri = sprintf('/api/data/analyses/%d/subjects', $analysisId);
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

    public function testOrderParameters(): void
    {
        $client = self::createClient();

        // Test ordering by id ASC and DESC
        $ascResponse = $this->apiRequest($client, 'GET', '/api/data/analysis_subjects?order[id]=asc');
        $this->assertSame(200, $ascResponse->getStatusCode());
        $ascMembers = $ascResponse->toArray()['member'] ?? [];
        $this->assertNotEmpty($ascMembers);

        $descResponse = $this->apiRequest($client, 'GET', '/api/data/analysis_subjects?order[id]=desc');
        $this->assertSame(200, $descResponse->getStatusCode());
        $descMembers = $descResponse->toArray()['member'] ?? [];
        $this->assertNotEmpty($descMembers);

        $this->assertLessThanOrEqual($ascMembers[1]['id'] ?? $ascMembers[0]['id'], $ascMembers[0]['id']);
        $this->assertGreaterThanOrEqual($descMembers[1]['id'] ?? $descMembers[0]['id'], $descMembers[0]['id']);

        // Test other allowed order parameters without errors
        $orderFields = [
            'analysis.identifier',
            'analysis.laboratory',
            'analysis.responsible',
            'analysis.type.value',
            'analysis.year',
            'resourceName',
        ];

        foreach ($orderFields as $field) {
            $resp = $this->apiRequest($client, 'GET', '/api/data/analysis_subjects?order['.$field.']=asc');
            $this->assertSame(200, $resp->getStatusCode(), sprintf('Failed sorting by %s', $field));
        }
    }
}
