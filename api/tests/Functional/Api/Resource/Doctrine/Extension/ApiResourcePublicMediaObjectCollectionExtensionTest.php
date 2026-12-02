<?php

namespace App\Tests\Functional\Api\Resource\Doctrine\Extension;

use App\Tests\Functional\AbstractApiTestCase;

class ApiResourcePublicMediaObjectCollectionExtensionTest extends AbstractApiTestCase
{
    public function testGetCollectionReturnOnlyPublicMediaObjectForUnauthenticatedUser()
    {
        $client = self::createClient();
        //        $response = $this->apiRequest($client, 'GET', '/api/data/stratigraphic_units?mediaObjects.mediaObject.type.group=image');
        $response = $this->apiRequest($client, 'GET', 'http://localhost/api/data/potteries?exists[mediaObjects]=true');

        $this->assertSame(200, $response->getStatusCode());
    }
}
