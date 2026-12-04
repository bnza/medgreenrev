<?php

namespace App\Tests\Functional\Api\Resource\Filter;

use ApiPlatform\Test\Client;
use App\Tests\Functional\AbstractApiTestCase;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

class GrantedIndividualFilterTest extends AbstractApiTestCase
{
    private Client $client;

    protected function setUp(): void
    {
        parent::setUp();
        static::$alwaysBootKernel = false;
        $this->parameterBag = self::getContainer()->get(ParameterBagInterface::class);
        $this->client = static::createClient();
    }

    public function testGrantedFilterWithAuthenticatedUserWithoutPrivilegesShouldReturnEmptySet(): void
    {
        $client = self::createClient();

        $token = $this->getUserToken($client, 'user_admin');

        $userData = [
            'email' => 'user_individual_new@example.com',
            'plainPassword' => 'StrongPass123!',
            'roles' => ['ROLE_USER'],
        ];

        $createResponse = $this->apiRequest($client, 'POST', '/api/admin/users', [
            'token' => $token,
            'json' => $userData,
        ]);

        $this->assertSame(201, $createResponse->getStatusCode());

        $token = $this->getUserToken($client, $userData['email'], $userData['plainPassword']);

        $response = $this->apiRequest($client, 'GET', '/api/data/individuals', [
            'token' => $token,
            'query' => ['granted' => 'true'],
        ]);

        $this->assertSame(200, $response->getStatusCode());
        $count = $response->toArray()['totalItems'];

        $this->assertEquals(0, $count);
    }

    public function testGrantedFilterWithAuthenticatedUserWithPrivilegesShouldReturnGrantedIndividuals(): void
    {
        $client = self::createClient();

        $token = $this->getUserToken($client, 'user_admin');

        $userData = [
            'email' => 'user_individual_priv@example.com',
            'plainPassword' => 'StrongPass123!',
            'roles' => ['ROLE_USER'],
        ];

        $createUserResponse = $this->apiRequest($client, 'POST', '/api/admin/users', [
            'token' => $token,
            'json' => $userData,
        ]);

        $this->assertSame(201, $createUserResponse->getStatusCode());
        $userId = $createUserResponse->toArray()['@id'];

        $sites = array_filter($this->getArchaeologicalSites(), function ($site) {
            return 'TO' === $site['code'];
        });

        $this->assertNotEmpty($sites);
        $siteIri = array_pop($sites)['@id'];

        $privilegeData = [
            'user' => $userId,
            'site' => $siteIri,
            'privilege' => 0,
        ];

        $createPrivilegeResponse = $this->apiRequest($client, 'POST', '/api/admin/site_user_privileges', [
            'token' => $token,
            'json' => $privilegeData,
        ]);

        $this->assertSame(201, $createPrivilegeResponse->getStatusCode());

        $allResponse = $this->apiRequest($client, 'GET', '/api/data/individuals?itemsPerPage=1000', [
            'token' => $token,
        ]);

        $allIndividuals = $allResponse->toArray()['member'];

        $expectedIndividuals = array_filter($allIndividuals, function ($individual) use ($siteIri) {
            return ($individual['stratigraphicUnit']['site']['@id'] ?? null) === $siteIri;
        });

        $userToken = $this->getUserToken($client, $userData['email'], $userData['plainPassword']);

        $response = $this->apiRequest($client, 'GET', '/api/data/individuals', [
            'token' => $userToken,
            'query' => ['granted' => 'true'],
        ]);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertGreaterThan(0, count($expectedIndividuals));
        $this->assertEquals(count($expectedIndividuals), $response->toArray()['totalItems']);
    }
}
