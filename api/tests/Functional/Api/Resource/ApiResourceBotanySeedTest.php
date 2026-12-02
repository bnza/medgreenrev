<?php

namespace App\Tests\Functional\Api\Resource;

use App\Tests\Functional\AbstractApiTestCase;

class ApiResourceBotanySeedTest extends AbstractApiTestCase
{
    use AnalysisJoinDeleteTestTrait;

    public function testDeleteBotanySeedIsBlockedWhenReferencedByAnalysisJoin(): void
    {
        $this->assertDeleteIsBlockedByAnalysisJoin(
            joinCollectionPaths: ['/api/data/analyses/botany/seeds'],
            expectedShortClassNames: ['AnalysisBotanySeed'],
        );
    }
}
