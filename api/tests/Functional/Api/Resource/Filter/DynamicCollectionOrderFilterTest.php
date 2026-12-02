<?php

namespace App\Tests\Functional\Api\Resource\Filter;

use App\Tests\Functional\AbstractApiTestCase;

class DynamicCollectionOrderFilterTest extends AbstractApiTestCase
{
    public function testAscSortingByChronologyLower(): void
    {
        $client = self::createClient();
        $token = $this->getUserToken($client, 'user_editor');

        $response = $this->apiRequest(
            $client,
            'GET',
            '/api/data/history/written_sources?order[centuries.century.chronologyLower]=asc',
            ['token' => $token]
        );

        $this->assertResponseIsSuccessful();
        $data = $response->toArray();
        $items = $data['member'];

        $lastMinLower = -999999;
        foreach ($items as $item) {
            $minLower = 999999;
            if (empty($item['centuries'])) {
                continue;
            }
            foreach ($item['centuries'] as $centuryJoin) {
                $lower = $centuryJoin['chronologyLower'];
                if ($lower < $minLower) {
                    $minLower = $lower;
                }
            }
            $this->assertGreaterThanOrEqual($lastMinLower, $minLower, 'ASC Sort failed for ID '.$item['id']);
            $lastMinLower = $minLower;
        }
    }

    public function testDescSortingByChronologyUpper(): void
    {
        $client = self::createClient();
        $token = $this->getUserToken($client, 'user_editor');

        $response = $this->apiRequest(
            $client,
            'GET',
            '/api/data/history/written_sources?order[centuries.century.chronologyUpper]=desc',
            ['token' => $token]
        );

        $this->assertResponseIsSuccessful();
        $data = $response->toArray();
        $items = $data['member'];

        $lastMaxUpper = 999999;
        foreach ($items as $item) {
            $maxUpper = -999999;
            if (empty($item['centuries'])) {
                continue;
            }
            foreach ($item['centuries'] as $centuryJoin) {
                $upper = $centuryJoin['chronologyUpper'];
                if ($upper > $maxUpper) {
                    $maxUpper = $upper;
                }
            }
            $this->assertLessThanOrEqual($lastMaxUpper, $maxUpper, 'DESC Sort failed for ID '.$item['id']);
            $lastMaxUpper = $maxUpper;
        }
    }
}
