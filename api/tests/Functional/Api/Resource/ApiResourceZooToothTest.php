<?php

namespace App\Tests\Functional\Api\Resource;

use App\Tests\Functional\AbstractApiTestCase;

class ApiResourceZooToothTest extends AbstractApiTestCase
{
    use AnalysisJoinDeleteTestTrait;

    public function testDeleteZooToothIsBlockedWhenReferencedByAnalysisJoin(): void
    {
        $this->assertDeleteIsBlockedByAnalysisJoin(
            joinCollectionPaths: ['/api/data/analyses/zoo/teeth'],
            expectedShortClassNames: ['AnalysisZooTooth'],
        );
    }
}
