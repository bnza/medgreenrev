<?php

namespace App\Tests\Functional\Api\Resource;

use App\Tests\Functional\AbstractApiTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class ApiResourceListViewTest extends AbstractApiTestCase
{
    #[DataProvider('listViewEndpointsProvider')]
    public function testGetCollectionAndFilter(string $uri): void
    {
        $client = self::createClient();

        $response = $this->apiRequest($client, 'GET', $uri);
        $this->assertSame(200, $response->getStatusCode());

        $data = $response->toArray();
        $this->assertIsArray($data['member'] ?? null);

        if (!empty($data['member'])) {
            $first = $data['member'][0];
            $this->assertArrayHasKey('value', $first);

            // Test filtering with partial value
            $val = $first['value'];
            $partial = substr($val, 0, min(3, strlen($val)));
            $filterResponse = $this->apiRequest($client, 'GET', $uri.'?value='.urlencode($partial));
            $this->assertSame(200, $filterResponse->getStatusCode());
            $filterData = $filterResponse->toArray();
            $this->assertIsArray($filterData['member'] ?? null);
            $this->assertNotEmpty($filterData['member']);
        }
    }

    public static function listViewEndpointsProvider(): array
    {
        return [
            ['/api/list/analyses/laboratories'],
            ['/api/list/calibration_curves'],
            ['/api/list/contexts/types'],
            ['/api/list/history/animal-terms'],
            ['/api/list/history/animals'],
            ['/api/list/history/plant-terms'],
            ['/api/list/history/plants'],
            ['/api/list/history/references'],
            ['/api/list/persons'],
            ['/api/list/pottery_colors'],
            ['/api/list/vocabulary/zoo/taxonomy_classes'],
            ['/api/list/vocabulary/zoo/taxonomy_families'],
        ];
    }

    public function testAreaAndBuildingViewFiltering(): void
    {
        $client = self::createClient();

        // Area collection
        $areaResponse = $this->apiRequest($client, 'GET', '/api/list/areas');
        $this->assertSame(200, $areaResponse->getStatusCode());
        $areaData = $areaResponse->toArray();
        $this->assertIsArray($areaData['member'] ?? null);

        if (!empty($areaData['member'])) {
            $firstArea = $areaData['member'][0];
            $siteIri = $firstArea['site'];
            $areaVal = $firstArea['value'];

            // Filter area by site
            $filteredAreaResponse = $this->apiRequest($client, 'GET', '/api/list/areas?site='.urlencode($siteIri));
            $this->assertSame(200, $filteredAreaResponse->getStatusCode());
            $filteredAreaData = $filteredAreaResponse->toArray();
            $this->assertNotEmpty($filteredAreaData['member']);

            // Filter area by exact value
            $filteredAreaValResponse = $this->apiRequest($client, 'GET', '/api/list/areas?value='.urlencode($areaVal));
            $this->assertSame(200, $filteredAreaValResponse->getStatusCode());
            $filteredAreaValData = $filteredAreaValResponse->toArray();
            $this->assertNotEmpty($filteredAreaValData['member']);
        }

        // Building collection
        $buildingResponse = $this->apiRequest($client, 'GET', '/api/list/buildings');
        $this->assertSame(200, $buildingResponse->getStatusCode());
        $buildingData = $buildingResponse->toArray();
        $this->assertIsArray($buildingData['member'] ?? null);

        if (!empty($buildingData['member'])) {
            $firstBuilding = $buildingData['member'][0];
            $siteIri = $firstBuilding['site'];
            $buildingVal = $firstBuilding['value'];

            // Filter building by site
            $filteredBuildingResponse = $this->apiRequest($client, 'GET', '/api/list/buildings?site='.urlencode($siteIri));
            $this->assertSame(200, $filteredBuildingResponse->getStatusCode());
            $filteredBuildingData = $filteredBuildingResponse->toArray();
            $this->assertNotEmpty($filteredBuildingData['member']);

            // Filter building by exact value
            $filteredBuildingValResponse = $this->apiRequest($client, 'GET', '/api/list/buildings?value='.urlencode($buildingVal));
            $this->assertSame(200, $filteredBuildingValResponse->getStatusCode());
            $filteredBuildingValData = $filteredBuildingValResponse->toArray();
            $this->assertNotEmpty($filteredBuildingValData['member']);

            // If area is set
            if (!empty($firstBuilding['area'])) {
                $filteredBuildingAreaResponse = $this->apiRequest(
                    $client,
                    'GET',
                    '/api/list/buildings?area='.urlencode($firstBuilding['area'])
                );
                $this->assertSame(200, $filteredBuildingAreaResponse->getStatusCode());
                $filteredBuildingAreaData = $filteredBuildingAreaResponse->toArray();
                $this->assertNotEmpty($filteredBuildingAreaData['member']);
            }
        }
    }
}
