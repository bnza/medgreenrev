<?php

namespace App\Tests\Functional\Api\Resource;

use App\Tests\Functional\AbstractApiTestCase;
use App\Tests\Functional\ApiTestFileUploadTrait;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

class ApiResourceMediaObjectTest extends AbstractApiTestCase
{
    use ApiTestFileUploadTrait;

    protected function setUp(): void
    {
        parent::setUp();
        static::$alwaysBootKernel = false;
        $container = self::getContainer();
        $this->parameterBag = $container->get(ParameterBagInterface::class);
        $this->setUpTestFileUpload($container);
    }

    public function testUploadTextFile(): void
    {
        $client = static::createClient();

        $token = $this->getUserToken($client, 'user_base');

        $uploadedFile = $this->getTestUploadFile('simple-text.txt');

        $types = $this->apiRequest($client, 'GET', '/api/vocabulary/media_object/types')->toArray();

        $type = $types['member'][0]['@id'];

        $response = $this->apiRequest($client, 'POST', '/api/data/media_objects', [
            'token' => $token,
            'headers' => ['Content-Type' => 'multipart/form-data'],
            'extra' => [
                'parameters' => [
                    'type' => $type,
                    'public' => 'false',
                    'description' => 'The media object description',
                ],
                'files' => [
                    'file' => $uploadedFile,
                ],
            ],
        ]);

        $this->assertSame(201, $response->getStatusCode());
        $this->assertResponseHeaderSame('content-type', 'application/ld+json');
    }

    public function testDuplicateFileShouldReturn422(): void
    {
        $client = static::createClient();

        $token = $this->getUserToken($client, 'user_base');

        $uploadedFile = $this->getTestUploadFile('simple-text.txt');

        $types = $this->apiRequest($client, 'GET', '/api/vocabulary/media_object/types')->toArray();

        $type = $types['member'][0]['@id'];

        $response = $this->apiRequest($client, 'POST', '/api/data/media_objects', [
            'token' => $token,
            'headers' => ['Content-Type' => 'multipart/form-data'],
            'extra' => [
                'parameters' => [
                    'type' => $type,
                    'description' => 'The media object description',
                ],
                'files' => [
                    'file' => $uploadedFile,
                ],
            ],
        ]);

        $this->assertSame(201, $response->getStatusCode());
        $this->assertResponseHeaderSame('content-type', 'application/ld+json');

        $uploadedFile = $this->getTestUploadFile('simple-text.txt');

        $response = $this->apiRequest($client, 'POST', '/api/data/media_objects', [
            'token' => $token,
            'headers' => ['Content-Type' => 'multipart/form-data'],
            'extra' => [
                'parameters' => [
                    'type' => $type,
                    'description' => 'The media object description',
                ],
                'files' => [
                    'file' => $uploadedFile,
                ],
            ],
        ]);

        $this->assertSame(422, $response->getStatusCode());
    }

    public function testGetMediaObjectBySha256(): void
    {
        $client = static::createClient();

        $token = $this->getUserToken($client, 'user_base');

        // First, get the collection to retrieve an existing SHA256
        $collectionResponse = $this->apiRequest($client, 'GET', '/api/data/media_objects', [
            'token' => $token,
        ]);

        $this->assertSame(200, $collectionResponse->getStatusCode());

        $collectionData = $collectionResponse->toArray();
        $firstMediaObject = $collectionData['member'][0];

        $sha256 = $firstMediaObject['sha256'];
        $expectedId = $firstMediaObject['id'];

        // Now test id still works
        $response = $this->apiRequest($client, 'GET', "/api/data/media_objects/{$expectedId}", [
            'token' => $token,
        ]);

        $this->assertSame(200, $response->getStatusCode());
        $mediaObject = $response->toArray();
        // Verify we got the same media object
        $this->assertSame($expectedId, $mediaObject['id'], 'Retrieved media object ID does not match expected ID');
        $this->assertSame($sha256, $mediaObject['sha256'], 'Retrieved media object SHA256 does not match requested SHA256');

        // Now test the SHA256 endpoint
        $response = $this->apiRequest($client, 'GET', "/api/data/media_objects/{$sha256}", [
            'token' => $token,
        ]);

        $this->assertSame(200, $response->getStatusCode());

        $mediaObject = $response->toArray();

        // Verify we got the same media object
        $this->assertSame($expectedId, $mediaObject['id'], 'Retrieved media object ID does not match expected ID');
        $this->assertSame($sha256, $mediaObject['sha256'], 'Retrieved media object SHA256 does not match requested SHA256');
    }

    public function testGetCollectionFiltering(): void
    {
        $client = static::createClient();
        $token = $this->getUserToken($client, 'user_admin');

        // Fetch baseline collection
        $baseResponse = $this->apiRequest($client, 'GET', '/api/data/media_objects?itemsPerPage=100', [
            'token' => $token,
        ]);
        $this->assertSame(200, $baseResponse->getStatusCode());
        $all = $baseResponse->toArray()['member'];
        $this->assertNotEmpty($all);

        $sample = $all[0];
        $sampleSha256 = $sample['sha256'];
        $sampleMimeType = $sample['mimeType'];
        $sampleOriginalFilename = $sample['originalFilename'];
        $sampleTypeIri = $sample['type']['@id'] ?? $sample['type'];
        $sampleSize = $sample['size'];

        // Exact / array sha256
        $res = $this->apiRequest($client, 'GET', '/api/data/media_objects?sha256='.$sampleSha256, ['token' => $token]);
        $this->assertSame(200, $res->getStatusCode());
        $this->assertGreaterThanOrEqual(1, $res->toArray()['totalItems']);

        $res = $this->apiRequest($client, 'GET', '/api/data/media_objects?sha256[]='.$sampleSha256, ['token' => $token]);
        $this->assertSame(200, $res->getStatusCode());
        $this->assertGreaterThanOrEqual(1, $res->toArray()['totalItems']);

        // Partial mimeType and originalFilename
        $res = $this->apiRequest($client, 'GET', '/api/data/media_objects?mimeType='.urlencode($sampleMimeType), ['token' => $token]);
        $this->assertSame(200, $res->getStatusCode());
        $this->assertGreaterThanOrEqual(1, $res->toArray()['totalItems']);

        $res = $this->apiRequest($client, 'GET', '/api/data/media_objects?originalFilename='.urlencode($sampleOriginalFilename), ['token' => $token]);
        $this->assertSame(200, $res->getStatusCode());
        $this->assertGreaterThanOrEqual(1, $res->toArray()['totalItems']);

        // Type IRI and array
        $res = $this->apiRequest($client, 'GET', '/api/data/media_objects?type='.urlencode($sampleTypeIri), ['token' => $token]);
        $this->assertSame(200, $res->getStatusCode());
        $this->assertGreaterThanOrEqual(1, $res->toArray()['totalItems']);

        $res = $this->apiRequest($client, 'GET', '/api/data/media_objects?type[]='.urlencode($sampleTypeIri), ['token' => $token]);
        $this->assertSame(200, $res->getStatusCode());
        $this->assertGreaterThanOrEqual(1, $res->toArray()['totalItems']);

        // Size exact and ranges
        $res = $this->apiRequest($client, 'GET', '/api/data/media_objects?size='.$sampleSize, ['token' => $token]);
        $this->assertSame(200, $res->getStatusCode());
        $this->assertGreaterThanOrEqual(1, $res->toArray()['totalItems']);

        $res = $this->apiRequest($client, 'GET', '/api/data/media_objects?size[gte]='.$sampleSize, ['token' => $token]);
        $this->assertSame(200, $res->getStatusCode());
        $this->assertGreaterThanOrEqual(1, $res->toArray()['totalItems']);

        // Boolean public
        $res = $this->apiRequest($client, 'GET', '/api/data/media_objects?public=true', ['token' => $token]);
        $this->assertSame(200, $res->getStatusCode());

        // Exists description
        $res = $this->apiRequest($client, 'GET', '/api/data/media_objects?exists[description]=true', ['token' => $token]);
        $this->assertSame(200, $res->getStatusCode());

        $res = $this->apiRequest($client, 'GET', '/api/data/media_objects?exists[description]=false', ['token' => $token]);
        $this->assertSame(200, $res->getStatusCode());
    }

    public function testGetCollectionOrdering(): void
    {
        $client = static::createClient();
        $token = $this->getUserToken($client, 'user_admin');

        $resAsc = $this->apiRequest($client, 'GET', '/api/data/media_objects?order[id]=asc&itemsPerPage=100', ['token' => $token]);
        $this->assertSame(200, $resAsc->getStatusCode());
        $ascIds = array_column($resAsc->toArray()['member'], 'id');

        $resDesc = $this->apiRequest($client, 'GET', '/api/data/media_objects?order[id]=desc&itemsPerPage=100', ['token' => $token]);
        $this->assertSame(200, $resDesc->getStatusCode());
        $descIds = array_column($resDesc->toArray()['member'], 'id');

        $this->assertSame($ascIds, array_reverse($descIds));

        // Order by mimeType
        $res = $this->apiRequest($client, 'GET', '/api/data/media_objects?order[mimeType]=asc&itemsPerPage=10', ['token' => $token]);
        $this->assertSame(200, $res->getStatusCode());

        // Order by type.group and type.value
        $res = $this->apiRequest($client, 'GET', '/api/data/media_objects?order[type.group]=asc&order[type.value]=asc&itemsPerPage=10', ['token' => $token]);
        $this->assertSame(200, $res->getStatusCode());
    }
}
