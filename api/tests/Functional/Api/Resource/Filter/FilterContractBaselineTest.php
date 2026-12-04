<?php

namespace App\Tests\Functional\Api\Resource\Filter;

use ApiPlatform\Doctrine\Orm\Filter\ExactFilter;
use ApiPlatform\Doctrine\Orm\Filter\ExistsFilter;
use ApiPlatform\Doctrine\Orm\Filter\IriFilter;
use ApiPlatform\Doctrine\Orm\Filter\PartialSearchFilter;
use ApiPlatform\OpenApi\Model\Parameter as OpenApiParameter;
use ApiPlatform\Test\Client;
use App\Doctrine\Filter\Parameter\GrantedParentSiteParameterFilter;
use App\Doctrine\Filter\Parameter\UnaccentedParameterFilter;
use App\Metadata\QueryParameter\ArrayQueryParameter;
use App\Metadata\QueryParameter\DateTimeRangeQueryParameter;
use App\Metadata\QueryParameter\ExactStringQueryParameter;
use App\Metadata\QueryParameter\ExistsQueryParameter;
use App\Metadata\QueryParameter\GrantedParentSiteQueryParameter;
use App\Metadata\QueryParameter\IntegerRangeQueryParameter;
use App\Metadata\QueryParameter\IriQueryParameter;
use App\Metadata\QueryParameter\PartialStringQueryParameter;
use App\Metadata\QueryParameter\RequestedOrderQueryParameter;
use App\Metadata\QueryParameter\UnaccentedQueryParameter;
use App\Tests\Functional\AbstractApiTestCase;

class FilterContractBaselineTest extends AbstractApiTestCase
{
    public function testAnalysisYearFilterShapesAndComposition(): void
    {
        $client = self::createClient();

        $exactIds = [1, 2, 3, 4, 5, 6, 7, 8, 9, 11, 13, 17, 18, 23, 24, 25, 26, 28, 29, 30, 32, 33, 34, 36, 38, 39, 41, 43, 44, 45, 46, 47, 49, 50, 52, 53, 54, 56];
        $rangeIds = [1, 2, 3, 4, 5, 6, 7, 8, 9, 11, 13, 17, 18, 23, 24, 25, 26, 28, 29, 30, 32, 33, 34, 36, 38, 39, 41, 43, 44, 45, 46, 47, 49, 50, 52, 53, 54, 56, 58, 59, 60];
        $exactUrl = '/api/data/analyses?itemsPerPage=100&year=2025';

        $this->assertSame($exactIds, $this->getIds($client, $exactUrl));
        $this->assertSame($rangeIds, $this->getIds($client, '/api/data/analyses?itemsPerPage=100&year%5Bgte%5D=2025'));
        $this->assertSame(
            [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 16, 17, 18, 19, 20, 21, 22, 23, 24, 25, 26, 27, 28, 29, 30, 31, 32, 33, 34, 35, 36, 37, 38, 39, 40, 41, 42, 43, 44, 45, 46, 47, 48, 49, 50, 51, 52, 53, 54, 55, 56, 57],
            $this->getIds($client, '/api/data/analyses?itemsPerPage=100&year%5Bbetween%5D=2024..2025'),
        );

        $invalidYear = $this->apiRequest($client, 'GET', '/api/data/analyses?itemsPerPage=100&year%5Bgte%5D=not-a-number');
        $this->assertSame(422, $invalidYear->getStatusCode());

        $this->assertSame(
            [58, 59, 60],
            $this->getIds($client, '/api/data/analyses?itemsPerPage=100&year=2025&year%5Bgte%5D=2026'),
        );
        $this->assertSame(
            $exactIds,
            $this->getIds($client, '/api/data/analyses?itemsPerPage=100&year%5Bgte%5D=2026&year=2025'),
        );
    }

    public function testExactAssociationSearchRequiresMatchingIriResourceAndAcceptsArrays(): void
    {
        $client = self::createClient();

        $this->assertSame(
            [24, 31, 32, 33, 34, 35, 36, 37, 38],
            $this->getIds($client, '/api/data/analyses?itemsPerPage=100&type=%2Fapi%2Fvocabulary%2Fanalysis%2Ftypes%2F101'),
        );
        $wrongResourceIri = $this->apiRequest(
            $client,
            'GET',
            '/api/data/analyses?itemsPerPage=100&type=%2Fapi%2Fvocabulary%2Fmedia_object%2Ftypes%2F101',
        );
        $this->assertSame(422, $wrongResourceIri->getStatusCode());
        $this->assertSame(
            [24, 31, 32, 33, 34, 35, 36, 37, 38, 56, 57, 58],
            $this->getIds($client, '/api/data/analyses?itemsPerPage=100&type%5B%5D=%2Fapi%2Fvocabulary%2Fanalysis%2Ftypes%2F101&type%5B%5D=%2Fapi%2Fvocabulary%2Fanalysis%2Ftypes%2F103'),
        );

        $wrongResourceIriArray = $this->apiRequest(
            $client,
            'GET',
            '/api/data/analyses?itemsPerPage=100&type%5B%5D=%2Fapi%2Fvocabulary%2Fanalysis%2Ftypes%2F101&type%5B%5D=%2Fapi%2Fvocabulary%2Fmedia_object%2Ftypes%2F101',
        );
        $this->assertSame(422, $wrongResourceIriArray->getStatusCode());
    }

    public function testIriQueryParameterMetadataAndTargetTypeConstraint(): void
    {
        foreach ([
            'site' => \App\Entity\Data\ArchaeologicalSite::class,
            'mediaObjects.mediaObject.type' => \App\Entity\Vocabulary\MediaObject\Type::class,
            'stratigraphicUnitContexts.context' => \App\Entity\Data\Context::class,
            'stratigraphicUnitSamples.sample' => \App\Entity\Data\Sample::class,
        ] as $property => $targetClass) {
            $parameter = new IriQueryParameter(property: $property, targetClass: $targetClass);
            $this->assertSame(['type' => 'string'], $parameter->getSchema());
            $this->assertSame($property, $parameter->getProperty());
            $this->assertInstanceOf(IriFilter::class, $parameter->getFilter());
            $this->assertFalse($parameter->getCastToArray());
            $this->assertNull($parameter->getOpenApi());
            $this->assertNull($parameter->getHydra());

            $constraints = $parameter->getConstraints();
            $this->assertCount(1, $constraints);
            $this->assertInstanceOf(\Symfony\Component\Validator\Constraints\AtLeastOneOf::class, $constraints[0]);
            $this->assertSame($targetClass, $constraints[0]->constraints[0]->type);
            $this->assertInstanceOf(\Symfony\Component\Validator\Constraints\All::class, $constraints[0]->constraints[1]);
            $this->assertSame($targetClass, $constraints[0]->constraints[1]->constraints[0]->type);
        }

        $hiddenParameter = new IriQueryParameter(
            property: 'mediaObjects.mediaObject.type',
            targetClass: \App\Entity\Vocabulary\MediaObject\Type::class,
            openApi: false,
            hydra: false,
        );
        $this->assertFalse($hiddenParameter->getOpenApi());
        $this->assertFalse($hiddenParameter->getHydra());

        $client = self::createClient();
        $openApiResponse = $client->request('GET', '/api/docs.jsonopenapi', [
            'headers' => ['Accept' => 'application/vnd.openapi+json'],
        ]);
        $this->assertSame(200, $openApiResponse->getStatusCode());
        $spec = $openApiResponse->toArray();
        $iriParameters = [
            'mediaObjects.mediaObject.type',
            'site',
            'stratigraphicUnitContexts.context',
            'stratigraphicUnitSamples.sample',
        ];

        foreach ([
            '/api/data/stratigraphic_units',
            '/api/data/archaeological_sites/{parentId}/stratigraphic_units',
            '/api/features/stratigraphic_units',
            '/api/features/export/stratigraphic_units',
            '/api/features/number_matched/stratigraphic_units',
            '/api/features/extent_matched/stratigraphic_units',
        ] as $path) {
            $parameters = $spec['paths'][$path]['get']['parameters'] ?? [];
            foreach ($iriParameters as $name) {
                $matches = array_values(array_filter(
                    $parameters,
                    static fn (array $candidate): bool => $name === $candidate['name'],
                ));
                $this->assertCount(1, $matches, sprintf('Expected one OpenAPI IRI parameter %s on %s.', $name, $path));
                $this->assertSame('string', $matches[0]['schema']['type']);
            }
        }

        foreach ([
            '/api/features/number_matched/stratigraphic_units',
            '/api/features/extent_matched/stratigraphic_units',
        ] as $path) {
            $parameters = $spec['paths'][$path]['get']['parameters'] ?? [];
            foreach ($iriParameters as $name) {
                $matches = array_values(array_filter(
                    $parameters,
                    static fn (array $candidate): bool => $name === $candidate['name'],
                ));
                $this->assertCount(1, $matches, sprintf('Expected one OpenAPI IRI parameter %s on %s.', $name, $path));
                $this->assertSame('string', $matches[0]['schema']['type']);
            }
        }

        $collectionResponse = $client->request('GET', '/api/data/stratigraphic_units?itemsPerPage=1', [
            'headers' => ['Accept' => 'application/ld+json'],
        ]);
        $this->assertSame(200, $collectionResponse->getStatusCode());
        $hydraMappings = $collectionResponse->toArray()['search']['mapping'] ?? [];
        foreach ($iriParameters as $name) {
            $matches = array_values(array_filter(
                $hydraMappings,
                static fn (array $mapping): bool => $name === $mapping['variable'] && $name === $mapping['property'],
            ));
            $this->assertCount(1, $matches, sprintf('Expected one Hydra mapping for %s.', $name));
        }
    }

    public function testExistsFalseUsesBracketedParameterAndKeepsOnlyNullValues(): void
    {
        $client = self::createClient();
        $response = $this->apiRequest($client, 'GET', '/api/data/analyses?itemsPerPage=100&exists%5Blaboratory%5D=false');

        $this->assertSame(200, $response->getStatusCode());
        $data = $response->toArray();
        $this->assertSame(39, $data['totalItems']);
        $this->assertNotEmpty($data['member']);
    }

    public function testBitmapScalarAndExplicitStrategiesHaveDifferentBaselineResults(): void
    {
        $client = self::createClient();
        $strategyIds = [61, 62, 63, 64, 67, 71, 72, 73, 74, 75, 76, 77, 78, 79, 80, 81, 82, 83, 84, 85, 88, 89, 90, 93, 95, 96, 102];

        $this->assertSame($strategyIds, $this->getIds($client, '/api/data/zoo/bones?itemsPerPage=100&endsPreserved%5Band%5D=1'));
        $this->assertSame($strategyIds, $this->getIds($client, '/api/data/zoo/bones?itemsPerPage=100&endsPreserved%5Bany%5D=1'));
        $this->assertSame(
            $strategyIds,
            $this->getIds($client, '/api/data/zoo/bones?itemsPerPage=100&endsPreserved%5Bany%5D=%2Fapi%2Fvocabulary%2Fzoo%2Fbone_end_preserved%2F1'),
        );
        $this->assertSame(
            [67, 75, 81, 82, 90, 95],
            $this->getIds($client, '/api/data/zoo/bones?itemsPerPage=100&endsPreserved=1'),
        );
    }

    public function testFalseLikeTeethValuesLeaveTheCollectionUnfiltered(): void
    {
        $client = self::createClient();
        $allIds = $this->getIds($client, '/api/vocabulary/zoo/bones');

        foreach (['false', '0', 'no', 'off'] as $value) {
            $this->assertSame($allIds, $this->getIds($client, '/api/vocabulary/zoo/bones?teeth='.$value));
        }

        $this->assertCount(2, $this->getIds($client, '/api/vocabulary/zoo/bones?teeth=true'));
    }

    public function testBooleanFalseFiltersToPrivateMediaForAnAdministrator(): void
    {
        $client = self::createClient();
        $token = $this->getUserToken($client, 'user_admin');
        $response = $this->apiRequest($client, 'GET', '/api/data/media_objects?itemsPerPage=100&public=false', [
            'token' => $token,
        ]);

        $this->assertSame(200, $response->getStatusCode());
        $members = $response->toArray()['member'];
        $this->assertNotEmpty($members);
        foreach ($members as $member) {
            $this->assertFalse($member['public']);
        }
    }

    public function testSharedMediaDescriptionSearchIsAccentInsensitive(): void
    {
        $client = self::createClient();
        $connection = self::getContainer()->get('doctrine')->getConnection();
        $this->assertSame(1, $connection->executeStatement('UPDATE media_objects SET description = ? WHERE id = ?', ['Baseline café marker', 1]));
        $this->assertSame(1, $connection->executeStatement('UPDATE media_objects SET description = ? WHERE id = ?', ['Baseline cafe marker', 3]));

        $prefix = '/api/data/stratigraphic_units?itemsPerPage=100&mediaObjects.mediaObject.description=';
        $this->assertSame([1, 3, 23, 25], $this->getIds($client, $prefix.'cafe%20marker'));
        $this->assertSame([1, 3, 23, 25], $this->getIds($client, $prefix.'caf%C3%A9%20marker'));
        $this->assertSame([1, 3, 23, 25], $this->getIds($client, $prefix.'CAFE%20MARKER'));
    }

    public function testStratigraphicUnitDescriptionAndInterpretationSearchAreAccentInsensitive(): void
    {
        $client = self::createClient();
        $connection = self::getContainer()->get('doctrine')->getConnection();
        $connection->executeStatement('UPDATE sus SET description = ? WHERE id = ?', ['Baseline café description', 1]);
        $connection->executeStatement('UPDATE sus SET description = ? WHERE id = ?', ['Baseline cafe description', 2]);
        $connection->executeStatement('UPDATE sus SET interpretation = ? WHERE id = ?', ['Baseline café interpretation', 3]);
        $connection->executeStatement('UPDATE sus SET interpretation = ? WHERE id = ?', ['Baseline cafe interpretation', 4]);

        $this->assertSame(
            [1, 2],
            $this->getIds($client, '/api/data/stratigraphic_units?itemsPerPage=100&description=Baseline%20cafe%20description'),
        );
        $this->assertSame(
            [1, 2],
            $this->getIds($client, '/api/data/stratigraphic_units?itemsPerPage=100&description=Baseline%20caf%C3%A9%20description'),
        );
        $this->assertSame(
            [3, 4],
            $this->getIds($client, '/api/data/stratigraphic_units?itemsPerPage=100&interpretation=Baseline%20cafe%20interpretation'),
        );
        $this->assertSame(
            [3, 4],
            $this->getIds($client, '/api/data/stratigraphic_units?itemsPerPage=100&interpretation=Baseline%20caf%C3%A9%20interpretation'),
        );
    }

    public function testDirectAnalysisMediaDescriptionSearchIsAccentInsensitive(): void
    {
        $client = self::createClient();
        $connection = self::getContainer()->get('doctrine')->getConnection();
        $this->assertSame(1, $connection->executeStatement('UPDATE media_objects SET description = ? WHERE id = ?', ['Baseline café marker', 17]));
        $this->assertSame(1, $connection->executeStatement('UPDATE media_objects SET description = ? WHERE id = ?', ['Baseline cafe marker', 18]));

        $prefix = '/api/data/analyses?itemsPerPage=100&mediaObjects.mediaObject.description=';
        $this->assertSame([1, 2, 3], $this->getIds($client, $prefix.'cafe%20marker'));
        $this->assertSame([1, 2, 3], $this->getIds($client, $prefix.'caf%C3%A9%20marker'));
        $this->assertSame([1, 2, 3], $this->getIds($client, $prefix.'CAFE%20MARKER'));
    }

    public function testSharedMediaExactArrayRangeAndExistence(): void
    {
        $client = self::createClient();
        $connection = self::getContainer()->get('doctrine')->getConnection();
        $connection->executeStatement('UPDATE media_objects SET size = 101, description = NULL WHERE id = 1');
        $connection->executeStatement('UPDATE media_objects SET size = 202, description = ? WHERE id = 3', ['baseline marker']);
        $base = '/api/data/stratigraphic_units?itemsPerPage=100';
        $first = 'b6ad6d39efb46e117dd4df63b6dbd160785b6b73f8727992036f7231a1031ab2';
        $second = 'd4cf61ec3086877b7845cecf1d2db8d6a1547c2f1569cb8679aaa2e57da24003';
        $sha = '&mediaObjects.mediaObject.sha256';
        $both = $base.$sha.'%5B%5D='.$first.$sha.'%5B%5D='.$second;

        $this->assertSame([1, 23], $this->getIds($client, $base.$sha.'='.$first));
        $this->assertSame([1, 3, 23, 25], $this->getIds($client, $both));
        $size = '&mediaObjects.mediaObject.size';
        $this->assertSame([1, 23], $this->getIds($client, $both.$size.'=101'));
        $this->assertSame([3, 25], $this->getIds($client, $both.$size.'=202'));
        $this->assertSame([], $this->getIds($client, $both.$size.'=999'));
        $this->assertSame([1, 23], $this->getIds($client, $both.$size.'%5B%5D=101'));
        $this->assertSame([1, 3, 23, 25], $this->getIds($client, $both.$size.'%5B%5D=101'.$size.'%5B%5D=202'));
        $this->assertSame([3, 25], $this->getIds($client, $both.$size.'%5Bgt%5D=101'));
        $this->assertSame([3, 25], $this->getIds($client, $both.$size.'%5Bgte%5D=202'));
        $this->assertSame([1, 23], $this->getIds($client, $both.$size.'%5Blt%5D=202'));
        $this->assertSame([1, 23], $this->getIds($client, $both.$size.'%5Blte%5D=101'));
        $this->assertSame([1, 23], $this->getIds($client, $both.'&mediaObjects.mediaObject.size%5Bbetween%5D=100..150'));
        $this->assertSame([3, 25], $this->getIds($client, $both.$size.'%5Bne%5D=101'));
        $invalidSize = $this->apiRequest($client, 'GET', $both.$size.'%5Bgte%5D=invalid');
        $this->assertSame(422, $invalidSize->getStatusCode());
        $this->assertSame([1, 23], $this->getIds($client, $both.'&exists%5BmediaObjects.mediaObject.description%5D=false'));
        $this->assertSame([3, 25], $this->getIds($client, $both.'&exists%5BmediaObjects.mediaObject.description%5D=true'));
        $this->assertSame([1, 23], $this->getIds($client, $both.'&mediaObjects.mediaObject.type=%2Fapi%2Fvocabulary%2Fmedia_object%2Ftypes%2F4'));
        $this->assertSame([1, 3, 23, 25], $this->getIds($client, $both.'&mediaObjects.mediaObject.type%5B%5D=%2Fapi%2Fvocabulary%2Fmedia_object%2Ftypes%2F4&mediaObjects.mediaObject.type%5B%5D=%2Fapi%2Fvocabulary%2Fmedia_object%2Ftypes%2F1'));
        $this->assertSame([], $this->getIds($client, $both.'&mediaObjects.mediaObject.type=4'));
        $this->assertSame([], $this->getIds($client, $both.'&mediaObjects.mediaObject.type=not-an-iri'));
        $this->assertSame(
            [1, 23],
            $this->getIds($client, $both.'&mediaObjects.mediaObject.type%5B%5D=%2Fapi%2Fvocabulary%2Fmedia_object%2Ftypes%2F4&mediaObjects.mediaObject.type%5B%5D=4'),
        );
        $wrongResourceIri = $this->apiRequest($client, 'GET', $both.'&mediaObjects.mediaObject.type=%2Fapi%2Fvocabulary%2Fzoo%2Fbones%2F1');
        $this->assertSame(422, $wrongResourceIri->getStatusCode());
    }

    public function testStratigraphicUnitExistsParametersMatchDatabaseState(): void
    {
        $client = self::createClient();
        $connection = self::getContainer()->get('doctrine')->getConnection();
        $base = '/api/data/stratigraphic_units?itemsPerPage=100';
        $allIds = $this->getIds($client, $base);
        $queries = [
            'exists[chronologyLower]' => 'SELECT id FROM sus WHERE chronology_lower IS NOT NULL ORDER BY id',
            'exists[chronologyUpper]' => 'SELECT id FROM sus WHERE chronology_upper IS NOT NULL ORDER BY id',
            'exists[description]' => 'SELECT id FROM sus WHERE description IS NOT NULL ORDER BY id',
            'exists[mediaObjects]' => 'SELECT id FROM sus su WHERE EXISTS (SELECT 1 FROM media_object_stratigraphic_units join_row WHERE join_row.item_id = su.id) ORDER BY id',
        ];

        foreach ($queries as $parameter => $sql) {
            $expectedTrue = array_map('intval', $connection->fetchFirstColumn($sql));
            $expectedFalse = array_values(array_diff($allIds, $expectedTrue));
            sort($expectedFalse);

            $encodedParameter = rawurlencode($parameter);
            $this->assertSame($expectedTrue, $this->getIds($client, $base.'&'.$encodedParameter.'=true'), $parameter);
            $this->assertSame($expectedFalse, $this->getIds($client, $base.'&'.$encodedParameter.'=false'), $parameter);
        }
    }

    public function testNestedMediaDescriptionExistenceMatchesIndependentDatabasePredicates(): void
    {
        $client = self::createClient();
        $connection = self::getContainer()->get('doctrine')->getConnection();
        $base = '/api/data/stratigraphic_units?itemsPerPage=100';
        $parameter = rawurlencode('exists[mediaObjects.mediaObject.description]');
        $firstSha = 'b6ad6d39efb46e117dd4df63b6dbd160785b6b73f8727992036f7231a1031ab2';
        $secondSha = 'd4cf61ec3086877b7845cecf1d2db8d6a1547c2f1569cb8679aaa2e57da24003';
        $shaFilters = '&mediaObjects.mediaObject.sha256%5B%5D='.$firstSha.'&mediaObjects.mediaObject.sha256%5B%5D='.$secondSha;
        $allIds = $this->getIds($client, $base);
        $standaloneIds = [];

        foreach ([
            'true' => 'mo.description IS NOT NULL',
            'false' => 'mo.description IS NULL',
        ] as $value => $descriptionPredicate) {
            $expectedIds = array_map('intval', $connection->fetchFirstColumn(
                'SELECT DISTINCT su.id FROM sus su JOIN media_object_stratigraphic_units join_row ON join_row.item_id = su.id JOIN media_objects mo ON mo.id = join_row.media_object_id WHERE '.$descriptionPredicate.' AND mo.public = true ORDER BY su.id',
            ));
            $expectedWithShaFilters = array_map('intval', $connection->fetchFirstColumn(
                'SELECT DISTINCT su.id FROM sus su JOIN media_object_stratigraphic_units join_row ON join_row.item_id = su.id JOIN media_objects mo ON mo.id = join_row.media_object_id WHERE '.$descriptionPredicate.' AND mo.public = true AND mo.sha256 IN (?, ?) ORDER BY su.id',
                [$firstSha, $secondSha],
            ));

            $this->assertNotEmpty($expectedIds, sprintf('Expected fixture rows for exists=%s.', $value));
            $this->assertNotSame($expectedIds, $expectedWithShaFilters, 'The fixture should distinguish the unfiltered SQL set from the SHA-constrained set.');
            $actualIds = $this->getIds($client, $base.'&'.$parameter.'='.$value);
            $actualIdsWithShaFilters = $this->getIds($client, $base.$shaFilters.'&'.$parameter.'='.$value);

            $this->assertSame($expectedIds, $actualIds, sprintf('Unexpected standalone IDs for exists=%s.', $value));
            $this->assertSame($expectedWithShaFilters, $actualIdsWithShaFilters, sprintf('Unexpected SHA-constrained IDs for exists=%s.', $value));
            $standaloneIds[$value] = $actualIds;
        }

        $complementOfTrueIds = array_values(array_diff($allIds, $standaloneIds['true']));
        sort($complementOfTrueIds);
        $this->assertNotSame($complementOfTrueIds, $standaloneIds['false'], 'Nested false existence means a joined null-description row, not the complement of true across all units.');
    }

    public function testStratigraphicUnitExistsParameterMetadataAndVisibility(): void
    {
        $parameter = new ExistsQueryParameter(property: 'mediaObjects.mediaObject.description');
        $this->assertSame(['type' => 'boolean'], $parameter->getSchema());
        $this->assertSame('mediaObjects.mediaObject.description', $parameter->getProperty());
        $this->assertInstanceOf(ExistsFilter::class, $parameter->getFilter());
        $this->assertNull($parameter->getOpenApi());
        $this->assertNull($parameter->getHydra());

        $hiddenParameter = new ExistsQueryParameter(property: 'description', openApi: false, hydra: false);
        $this->assertFalse($hiddenParameter->getOpenApi());
        $this->assertFalse($hiddenParameter->getHydra());

        $client = self::createClient();
        $response = $client->request('GET', '/api/docs.jsonopenapi', [
            'headers' => ['Accept' => 'application/vnd.openapi+json'],
        ]);
        $this->assertSame(200, $response->getStatusCode());
        $spec = $response->toArray();
        $parameters = [
            'exists[chronologyLower]',
            'exists[chronologyUpper]',
            'exists[description]',
            'exists[mediaObjects]',
            'exists[mediaObjects.mediaObject.description]',
        ];

        foreach ([
            '/api/data/stratigraphic_units',
            '/api/data/archaeological_sites/{parentId}/stratigraphic_units',
            '/api/features/stratigraphic_units',
            '/api/features/export/stratigraphic_units',
        ] as $path) {
            foreach ($parameters as $name) {
                $matches = array_values(array_filter(
                    $spec['paths'][$path]['get']['parameters'] ?? [],
                    static fn (array $candidate): bool => $name === $candidate['name'],
                ));
                $this->assertCount(1, $matches, sprintf('Expected one %s parameter on %s.', $name, $path));
                $this->assertSame('boolean', $matches[0]['schema']['type']);
            }
        }

        foreach ([
            '/api/features/number_matched/stratigraphic_units',
            '/api/features/extent_matched/stratigraphic_units',
        ] as $path) {
            $this->assertArrayHasKey($path, $spec['paths']);
            $this->assertArrayHasKey('get', $spec['paths'][$path]);

            $documentedParameters = $spec['paths'][$path]['get']['parameters'] ?? [];
            foreach ($parameters as $name) {
                $matches = array_values(array_filter(
                    $documentedParameters,
                    static fn (array $candidate): bool => $name === $candidate['name'],
                ));
                $this->assertCount(1, $matches, sprintf('Expected one %s parameter on %s.', $name, $path));
                $this->assertSame('boolean', $matches[0]['schema']['type']);
            }
        }

        $collection = $this->apiRequest($client, 'GET', '/api/data/stratigraphic_units');
        $this->assertSame(200, $collection->getStatusCode());
        $mappings = $collection->toArray()['search']['mapping'];
        foreach ($parameters as $name) {
            $this->assertTrue(array_any($mappings, static fn (array $mapping): bool => $name === $mapping['variable']));
        }

        $token = $this->getUserToken($client, 'user_admin');
        foreach ([
            '/api/features/number_matched/stratigraphic_units',
            '/api/features/extent_matched/stratigraphic_units',
        ] as $path) {
            foreach ($parameters as $name) {
                $filtered = $this->apiRequest($client, 'GET', $path.'?'.rawurlencode($name).'=true', ['token' => $token]);
                $this->assertSame(200, $filtered->getStatusCode(), $path.' '.$name.' '.$filtered->getContent(false));
            }
        }
    }

    public function testStratigraphicUnitGrantedParameterMetadataAndVisibility(): void
    {
        $description = 'When enabled, filters stratigraphic units to sites where the current user has privileges. Anonymous users receive no results; administrators are not restricted by this filter. An absent or false value leaves results unfiltered. This is a query filter, not an authorization control.';
        $parameter = new GrantedParentSiteQueryParameter();
        $this->assertSame(['type' => 'string'], $parameter->getSchema());
        $this->assertSame('site', $parameter->getProperty());
        $this->assertSame(GrantedParentSiteParameterFilter::class, $parameter->getFilter());
        $this->assertSame($description, $parameter->getDescription());
        $this->assertNull($parameter->getOpenApi());
        $this->assertNull($parameter->getHydra());

        $contextParameter = new GrantedParentSiteQueryParameter(resourceLabel: 'contexts');
        $this->assertStringContainsString('filters contexts to sites', $contextParameter->getDescription());

        $hiddenParameter = new GrantedParentSiteQueryParameter(openApi: false, hydra: false);
        $this->assertFalse($hiddenParameter->getOpenApi());
        $this->assertFalse($hiddenParameter->getHydra());

        $client = self::createClient();
        $openApiResponse = $client->request('GET', '/api/docs.jsonopenapi', [
            'headers' => ['Accept' => 'application/vnd.openapi+json'],
        ]);
        $this->assertSame(200, $openApiResponse->getStatusCode());
        $spec = $openApiResponse->toArray();
        $collectionPaths = [
            '/api/data/stratigraphic_units',
            '/api/data/archaeological_sites/{parentId}/stratigraphic_units',
            '/api/features/stratigraphic_units',
            '/api/features/export/stratigraphic_units',
        ];

        foreach ($collectionPaths as $path) {
            $matches = array_values(array_filter(
                $spec['paths'][$path]['get']['parameters'] ?? [],
                static fn (array $candidate): bool => 'granted' === $candidate['name'],
            ));
            $this->assertCount(1, $matches, sprintf('Expected one granted parameter on %s.', $path));
            $this->assertSame('string', $matches[0]['schema']['type']);
            $this->assertSame($description, $matches[0]['description']);
        }

        foreach ([
            '/api/features/number_matched/stratigraphic_units',
            '/api/features/extent_matched/stratigraphic_units',
        ] as $path) {
            $matches = array_values(array_filter(
                $spec['paths'][$path]['get']['parameters'] ?? [],
                static fn (array $candidate): bool => 'granted' === $candidate['name'],
            ));
            $this->assertCount(1, $matches, sprintf('Expected one granted parameter on %s.', $path));
            $this->assertSame('string', $matches[0]['schema']['type']);
            $this->assertSame($description, $matches[0]['description']);
        }

        foreach ([
            '/api/data/stratigraphic_units',
            '/api/data/archaeological_sites/1/stratigraphic_units',
        ] as $path) {
            $collection = $this->apiRequest($client, 'GET', $path);
            $this->assertSame(200, $collection->getStatusCode(), $path.' '.$collection->getContent(false));
            $mappings = $collection->toArray()['search']['mapping'];
            $this->assertTrue(array_any($mappings, static fn (array $mapping): bool => 'granted' === $mapping['variable']));
        }

        $token = $this->getUserToken($client, 'user_admin');
        foreach ([
            '/api/features/number_matched/stratigraphic_units',
            '/api/features/extent_matched/stratigraphic_units',
        ] as $path) {
            $filtered = $this->apiRequest($client, 'GET', $path.'?granted=true', ['token' => $token]);
            $this->assertSame(200, $filtered->getStatusCode(), $path.' '.$filtered->getContent(false));
            $this->assertFalse(array_any(
                $filtered->toArray()['search']['mapping'] ?? [],
                static fn (array $mapping): bool => 'granted' === $mapping['variable'],
            ));
        }
    }

    public function testStratigraphicUnitSha256ParameterMetadataAndVisibility(): void
    {
        $parameter = new ExactStringQueryParameter(property: 'mediaObjects.mediaObject.sha256');
        $this->assertSame(['type' => 'string'], $parameter->getSchema());
        $this->assertSame('mediaObjects.mediaObject.sha256', $parameter->getProperty());
        $this->assertInstanceOf(ExactFilter::class, $parameter->getFilter());
        $this->assertFalse($parameter->getCastToArray());
        $this->assertNull($parameter->getOpenApi());
        $this->assertNull($parameter->getHydra());

        $hiddenParameter = new ExactStringQueryParameter(property: 'mediaObjects.mediaObject.sha256', openApi: false, hydra: false);
        $this->assertFalse($hiddenParameter->getOpenApi());
        $this->assertFalse($hiddenParameter->getHydra());

        $client = self::createClient();
        $response = $client->request('GET', '/api/docs.jsonopenapi', [
            'headers' => ['Accept' => 'application/vnd.openapi+json'],
        ]);
        $this->assertSame(200, $response->getStatusCode());
        $spec = $response->toArray();

        foreach ([
            '/api/data/stratigraphic_units',
            '/api/data/archaeological_sites/{parentId}/stratigraphic_units',
            '/api/features/stratigraphic_units',
            '/api/features/export/stratigraphic_units',
        ] as $path) {
            $parameters = $spec['paths'][$path]['get']['parameters'] ?? [];
            $scalarMatches = array_values(array_filter(
                $parameters,
                static fn (array $candidate): bool => 'mediaObjects.mediaObject.sha256' === $candidate['name'],
            ));
            $arrayMatches = array_values(array_filter(
                $parameters,
                static fn (array $candidate): bool => 'mediaObjects.mediaObject.sha256[]' === $candidate['name'],
            ));

            $this->assertCount(1, $scalarMatches, sprintf('Expected one scalar SHA-256 parameter on %s.', $path));
            $this->assertSame('string', $scalarMatches[0]['schema']['type']);
            $this->assertCount(1, $arrayMatches, sprintf('Expected one array SHA-256 parameter on %s.', $path));
            $this->assertSame('array', $arrayMatches[0]['schema']['type']);
            $this->assertSame('string', $arrayMatches[0]['schema']['items']['type']);
        }

        $token = $this->getUserToken($client, 'user_admin');
        $sha = 'b6ad6d39efb46e117dd4df63b6dbd160785b6b73f8727992036f7231a1031ab2';
        $filter = '?mediaObjects.mediaObject.sha256='.$sha
            .'&mediaObjects.mediaObject.type=%2Fapi%2Fvocabulary%2Fmedia_object%2Ftypes%2F4';
        $filteredCollection = $this->apiRequest(
            $client,
            'GET',
            '/api/data/stratigraphic_units?itemsPerPage=100&'.substr($filter, 1),
            ['token' => $token],
        );
        $this->assertSame(200, $filteredCollection->getStatusCode());
        $siteIris = array_unique(array_column(array_column($filteredCollection->toArray()['member'], 'site'), '@id'));

        $numberMatched = $this->apiRequest($client, 'GET', '/api/features/number_matched/stratigraphic_units'.$filter, ['token' => $token]);
        $this->assertSame(200, $numberMatched->getStatusCode());
        $this->assertSame(count($siteIris), $numberMatched->toArray()['numberMatched']);

        $extentMatched = $this->apiRequest($client, 'GET', '/api/features/extent_matched/stratigraphic_units'.$filter, ['token' => $token]);
        $this->assertSame(200, $extentMatched->getStatusCode());
        $this->assertArrayHasKey('extent', $extentMatched->toArray());
    }

    public function testStratigraphicUnitArrayQueryParameterSchemasMatchPropertyTypes(): void
    {
        $stringParameter = new ArrayQueryParameter(property: 'site');
        $this->assertSame(['type' => 'array', 'items' => ['type' => 'string']], $stringParameter->getSchema());
        $this->assertSame('site', $stringParameter->getProperty());
        $this->assertSame([], $stringParameter->getConstraints());

        $integerParameter = new ArrayQueryParameter(property: 'number', itemsSchema: ['type' => 'integer']);
        $this->assertSame(['type' => 'array', 'items' => ['type' => 'integer']], $integerParameter->getSchema());
        $this->assertSame('number', $integerParameter->getProperty());

        $arraySchemas = [
            'mediaObjects.mediaObject.sha256[]' => ['type' => 'string'],
            'mediaObjects.mediaObject.type.group[]' => ['type' => 'string'],
            'mediaObjects.mediaObject.type[]' => ['type' => 'string'],
            'mediaObjects.mediaObject.uploadDate[]' => ['type' => 'string'],
            'mediaObjects.mediaObject.size[]' => ['type' => 'integer'],
            'site[]' => ['type' => 'string'],
            'area[]' => ['type' => 'string'],
            'building[]' => ['type' => 'string'],
            'chronologyLower[]' => ['type' => 'integer'],
            'chronologyUpper[]' => ['type' => 'integer'],
            'stratigraphicUnitContexts.context[]' => ['type' => 'string'],
            'stratigraphicUnitSamples.sample[]' => ['type' => 'string'],
            'number[]' => ['type' => 'integer'],
            'year[]' => ['type' => 'integer'],
        ];

        $client = self::createClient();
        $response = $client->request('GET', '/api/docs.jsonopenapi', [
            'headers' => ['Accept' => 'application/vnd.openapi+json'],
        ]);
        $this->assertSame(200, $response->getStatusCode());
        $spec = $response->toArray();

        foreach ([
            '/api/data/stratigraphic_units',
            '/api/data/archaeological_sites/{parentId}/stratigraphic_units',
            '/api/features/stratigraphic_units',
            '/api/features/export/stratigraphic_units',
            '/api/features/number_matched/stratigraphic_units',
            '/api/features/extent_matched/stratigraphic_units',
        ] as $path) {
            $parameters = $spec['paths'][$path]['get']['parameters'] ?? [];

            foreach ($arraySchemas as $name => $itemsSchema) {
                $matches = array_values(array_filter(
                    $parameters,
                    static fn (array $parameter): bool => $parameter['name'] === $name,
                ));
                $this->assertCount(1, $matches, sprintf('Expected one %s parameter on %s.', $name, $path));
                $this->assertSame('array', $matches[0]['schema']['type'], sprintf('%s must be an array on %s.', $name, $path));
                $this->assertSame($itemsSchema, $matches[0]['schema']['items'], sprintf('%s has an incorrect item schema on %s.', $name, $path));
            }
        }
    }

    public function testStratigraphicUnitPartialStringParameterMetadataAndVisibility(): void
    {
        $properties = [
            'mediaObjects.mediaObject.originalFilename',
            'mediaObjects.mediaObject.mimeType',
            'mediaObjects.mediaObject.uploadedBy.email',
            'stratigraphicUnitContexts.context.name',
        ];

        foreach ($properties as $property) {
            $parameter = new PartialStringQueryParameter(property: $property);
            $this->assertSame(['type' => 'string'], $parameter->getSchema());
            $this->assertSame($property, $parameter->getProperty());
            $this->assertInstanceOf(PartialSearchFilter::class, $parameter->getFilter());
            $this->assertFalse($parameter->getCastToArray());
            $this->assertNull($parameter->getOpenApi());
            $this->assertNull($parameter->getHydra());
        }

        $hiddenParameter = new PartialStringQueryParameter(
            property: 'mediaObjects.mediaObject.originalFilename',
            openApi: false,
            hydra: false,
        );
        $this->assertFalse($hiddenParameter->getOpenApi());
        $this->assertFalse($hiddenParameter->getHydra());

        $client = self::createClient();
        $openApiResponse = $client->request('GET', '/api/docs.jsonopenapi', [
            'headers' => ['Accept' => 'application/vnd.openapi+json'],
        ]);
        $this->assertSame(200, $openApiResponse->getStatusCode());
        $spec = $openApiResponse->toArray();
        $collectionPaths = [
            '/api/data/stratigraphic_units',
            '/api/data/archaeological_sites/{parentId}/stratigraphic_units',
            '/api/features/stratigraphic_units',
            '/api/features/export/stratigraphic_units',
        ];

        foreach ($collectionPaths as $path) {
            $parameters = $spec['paths'][$path]['get']['parameters'] ?? [];
            foreach ($properties as $property) {
                $matches = array_values(array_filter(
                    $parameters,
                    static fn (array $candidate): bool => $property === $candidate['name'],
                ));
                $this->assertCount(1, $matches, sprintf('Expected one %s parameter on %s.', $property, $path));
                $this->assertSame('string', $matches[0]['schema']['type']);
                $this->assertNotContains($property.'[]', array_column($parameters, 'name'));
            }
        }

        foreach ([
            '/api/data/stratigraphic_units',
            '/api/data/archaeological_sites/1/stratigraphic_units',
        ] as $path) {
            $collection = $this->apiRequest($client, 'GET', $path);
            $this->assertSame(200, $collection->getStatusCode(), $path.' '.$collection->getContent(false));
            $mappings = $collection->toArray()['search']['mapping'];
            foreach ($properties as $property) {
                $this->assertTrue(
                    array_any($mappings, static fn (array $mapping): bool => $property === $mapping['variable']),
                    sprintf('Expected Hydra mapping for %s on %s.', $property, $path),
                );
            }
        }

        $token = $this->getUserToken($client, 'user_admin');
        foreach ([
            '/api/features/number_matched/stratigraphic_units',
            '/api/features/extent_matched/stratigraphic_units',
        ] as $path) {
            foreach ($properties as $property) {
                $response = $this->apiRequest($client, 'GET', $path.'?'.rawurlencode($property).'=not-a-match', ['token' => $token]);
                $this->assertSame(200, $response->getStatusCode(), $path.' '.$response->getContent(false));
                $this->assertFalse(
                    array_any($response->toArray()['search']['mapping'] ?? [], static fn (array $mapping): bool => $property === $mapping['variable']),
                );
            }
        }
    }

    public function testStratigraphicUnitUnaccentedParametersMetadataAndVisibility(): void
    {
        $properties = [
            'mediaObjects.mediaObject.description',
            'description',
            'interpretation',
        ];

        foreach ($properties as $property) {
            $parameter = new UnaccentedQueryParameter(property: $property);
            $this->assertSame(['type' => 'string'], $parameter->getSchema());
            $this->assertSame($property, $parameter->getProperty());
            $this->assertInstanceOf(UnaccentedParameterFilter::class, $parameter->getFilter());
            $this->assertNull($parameter->getOpenApi());
            $this->assertNull($parameter->getHydra());
        }

        $hiddenParameter = new UnaccentedQueryParameter(
            property: 'mediaObjects.mediaObject.description',
            openApi: false,
            hydra: false,
        );
        $this->assertFalse($hiddenParameter->getOpenApi());
        $this->assertFalse($hiddenParameter->getHydra());

        $client = self::createClient();
        $openApiResponse = $client->request('GET', '/api/docs.jsonopenapi', [
            'headers' => ['Accept' => 'application/vnd.openapi+json'],
        ]);
        $this->assertSame(200, $openApiResponse->getStatusCode());
        $spec = $openApiResponse->toArray();
        $collectionPaths = [
            '/api/data/stratigraphic_units',
            '/api/data/archaeological_sites/{parentId}/stratigraphic_units',
            '/api/features/stratigraphic_units',
            '/api/features/export/stratigraphic_units',
        ];

        foreach ($collectionPaths as $path) {
            $parameters = $spec['paths'][$path]['get']['parameters'] ?? [];
            foreach ($properties as $property) {
                $matches = array_values(array_filter(
                    $parameters,
                    static fn (array $candidate): bool => $property === $candidate['name'],
                ));
                $this->assertCount(1, $matches, sprintf('Expected one %s parameter on %s.', $property, $path));
                $this->assertSame('string', $matches[0]['schema']['type']);
            }
        }

        foreach ([
            '/api/features/number_matched/stratigraphic_units',
            '/api/features/extent_matched/stratigraphic_units',
        ] as $path) {
            $parameters = $spec['paths'][$path]['get']['parameters'] ?? [];
            foreach ($properties as $property) {
                $matches = array_values(array_filter(
                    $parameters,
                    static fn (array $candidate): bool => $property === $candidate['name'],
                ));
                $this->assertCount(1, $matches, sprintf('Expected one %s parameter on %s.', $property, $path));
                $this->assertSame('string', $matches[0]['schema']['type']);
            }
        }

        foreach ([
            '/api/data/stratigraphic_units',
            '/api/data/archaeological_sites/1/stratigraphic_units',
        ] as $path) {
            $collection = $this->apiRequest($client, 'GET', $path);
            $this->assertSame(200, $collection->getStatusCode(), $path.' '.$collection->getContent(false));
            $mappings = $collection->toArray()['search']['mapping'];
            foreach ($properties as $property) {
                $this->assertTrue(
                    array_any($mappings, static fn (array $mapping): bool => $property === $mapping['variable']),
                    sprintf('Expected Hydra mapping for %s on %s.', $property, $path),
                );
            }
        }

        $token = $this->getUserToken($client, 'user_admin');
        foreach ([
            '/api/features/number_matched/stratigraphic_units',
            '/api/features/extent_matched/stratigraphic_units',
        ] as $path) {
            foreach ($properties as $property) {
                $response = $this->apiRequest($client, 'GET', $path.'?'.rawurlencode($property).'=not-a-match', ['token' => $token]);
                $this->assertSame(200, $response->getStatusCode(), $path.' '.$response->getContent(false));
                $this->assertFalse(
                    array_any($response->toArray()['search']['mapping'] ?? [], static fn (array $mapping): bool => $property === $mapping['variable']),
                );
            }
        }
    }

    public function testStratigraphicUnitAreaBuildingAndMediaTypeGroupParameters(): void
    {
        $client = self::createClient();
        $connection = self::getContainer()->get('doctrine')->getConnection();
        $base = '/api/data/stratigraphic_units?itemsPerPage=100';

        foreach ([
            'area' => ['1000', '2000'],
            'building' => ['A', '1'],
        ] as $property => [$firstValue, $secondValue]) {
            $expectedScalarIds = array_map('intval', $connection->fetchFirstColumn(
                sprintf('SELECT id FROM sus WHERE %s = ? ORDER BY id', $property),
                [$firstValue],
            ));
            $expectedArrayIds = array_map('intval', $connection->fetchFirstColumn(
                sprintf('SELECT id FROM sus WHERE %s IN (?, ?) ORDER BY id', $property),
                [$firstValue, $secondValue],
            ));
            $scalarParameter = rawurlencode($property).'='.rawurlencode($firstValue);
            $arrayParameter = rawurlencode($property.'[]').'='.rawurlencode($firstValue)
                .'&'.rawurlencode($property.'[]').'='.rawurlencode($secondValue);

            $this->assertNotEmpty($expectedScalarIds, sprintf('Expected fixture rows for %s=%s.', $property, $firstValue));
            $this->assertNotSame($expectedScalarIds, $expectedArrayIds, sprintf('The fixture values for %s should produce distinct scalar and array result sets.', $property));
            $this->assertSame($expectedScalarIds, $this->getIds($client, $base.'&'.$scalarParameter));
            $this->assertSame($expectedArrayIds, $this->getIds($client, $base.'&'.$arrayParameter));
        }

        $expectedMediaGroupIds = array_map('intval', $connection->fetchFirstColumn(
            'SELECT DISTINCT su.id FROM sus su JOIN media_object_stratigraphic_units join_row ON join_row.item_id = su.id JOIN media_objects mo ON mo.id = join_row.media_object_id JOIN vocabulary.media_object_types mot ON mot.id = mo.type_id WHERE mo.public = true AND mot.type_group = ? ORDER BY su.id',
            ['document'],
        ));
        $expectedMediaGroupArrayIds = array_map('intval', $connection->fetchFirstColumn(
            'SELECT DISTINCT su.id FROM sus su JOIN media_object_stratigraphic_units join_row ON join_row.item_id = su.id JOIN media_objects mo ON mo.id = join_row.media_object_id JOIN vocabulary.media_object_types mot ON mot.id = mo.type_id WHERE mo.public = true AND mot.type_group IN (?, ?) ORDER BY su.id',
            ['document', 'image'],
        ));
        $this->assertNotEmpty($expectedMediaGroupIds);
        $this->assertNotSame($expectedMediaGroupIds, $expectedMediaGroupArrayIds);
        $this->assertSame(
            $expectedMediaGroupIds,
            $this->getIds($client, $base.'&mediaObjects.mediaObject.type.group=document'),
        );
        $this->assertSame(
            $expectedMediaGroupArrayIds,
            $this->getIds($client, $base.'&mediaObjects.mediaObject.type.group%5B%5D=document&mediaObjects.mediaObject.type.group%5B%5D=image'),
        );

        $openApiResponse = $client->request('GET', '/api/docs.jsonopenapi', [
            'headers' => ['Accept' => 'application/vnd.openapi+json'],
        ]);
        $this->assertSame(200, $openApiResponse->getStatusCode());
        $spec = $openApiResponse->toArray();
        $documentedParameters = [
            'area' => 'string',
            'area[]' => 'array',
            'building' => 'string',
            'building[]' => 'array',
            'mediaObjects.mediaObject.type.group' => 'string',
            'mediaObjects.mediaObject.type.group[]' => 'array',
        ];

        foreach ([
            '/api/data/stratigraphic_units',
            '/api/data/archaeological_sites/{parentId}/stratigraphic_units',
            '/api/features/stratigraphic_units',
            '/api/features/export/stratigraphic_units',
        ] as $path) {
            $parameters = $spec['paths'][$path]['get']['parameters'] ?? [];

            foreach ($documentedParameters as $name => $type) {
                $matches = array_values(array_filter(
                    $parameters,
                    static fn (array $parameter): bool => $parameter['name'] === $name,
                ));
                $this->assertCount(1, $matches, sprintf('%s must have one OpenAPI entry on %s.', $name, $path));
                $this->assertSame($type, $matches[0]['schema']['type']);
                if ('array' === $type) {
                    $this->assertSame('string', $matches[0]['schema']['items']['type']);
                }
            }
        }

        $collection = $this->apiRequest($client, 'GET', '/api/data/stratigraphic_units');
        $this->assertSame(200, $collection->getStatusCode());
        $mappings = $collection->toArray()['search']['mapping'];
        foreach (array_keys($documentedParameters) as $name) {
            $this->assertTrue(array_any($mappings, static fn (array $mapping): bool => $mapping['variable'] === $name));
        }

        $token = $this->getUserToken($client, 'user_admin');
        foreach ([
            'area' => '1000',
            'building' => 'A',
            'mediaObjects.mediaObject.type.group' => 'document',
        ] as $name => $value) {
            $query = rawurlencode($name).'='.rawurlencode($value);
            $filteredCollection = $this->apiRequest($client, 'GET', $base.'&'.$query, ['token' => $token]);
            $this->assertSame(200, $filteredCollection->getStatusCode());
            $siteIris = array_unique(array_column(array_column($filteredCollection->toArray()['member'], 'site'), '@id'));

            $numberMatched = $this->apiRequest($client, 'GET', '/api/features/number_matched/stratigraphic_units?'.$query, ['token' => $token]);
            $this->assertSame(200, $numberMatched->getStatusCode());
            $this->assertSame(count($siteIris), $numberMatched->toArray()['numberMatched']);

            $extentMatched = $this->apiRequest($client, 'GET', '/api/features/extent_matched/stratigraphic_units?'.$query, ['token' => $token]);
            $this->assertSame(200, $extentMatched->getStatusCode());
            $this->assertArrayHasKey('extent', $extentMatched->toArray());
        }
    }

    public function testSharedMediaBooleanCastingPreservesPublicVisibility(): void
    {
        $client = self::createClient();
        $token = $this->getUserToken($client, 'user_admin');
        $connection = self::getContainer()->get('doctrine')->getConnection();
        $connection->executeStatement('UPDATE media_objects SET public = false WHERE id = 3');
        $base = '/api/data/stratigraphic_units?itemsPerPage=100';
        $sha = '&mediaObjects.mediaObject.sha256%5B%5D=';
        $both = $base.$sha.'b6ad6d39efb46e117dd4df63b6dbd160785b6b73f8727992036f7231a1031ab2'.$sha.'d4cf61ec3086877b7845cecf1d2db8d6a1547c2f1569cb8679aaa2e57da24003';
        $public = '&mediaObjects.mediaObject.public=';

        $this->assertSame([1, 23], $this->getIds($client, $both.$public.'true', $token));
        $this->assertSame([1, 23], $this->getIds($client, $both.$public.'1', $token));
        $this->assertSame([3, 25], $this->getIds($client, $both.$public.'false', $token));
        $this->assertSame([3, 25], $this->getIds($client, $both.$public.'0', $token));
        $invalid = $this->apiRequest($client, 'GET', $both.$public.'invalid', ['token' => $token]);
        $this->assertSame(422, $invalid->getStatusCode());
        $invalidArray = $this->apiRequest($client, 'GET', $both.'&mediaObjects.mediaObject.public%5B%5D=invalid', ['token' => $token]);
        $this->assertSame(422, $invalidArray->getStatusCode());
        $this->assertSame([1, 23], $this->getIds($client, $both));
        $this->assertSame([1, 23], $this->getIds($client, $both.$public.'true'));
        $this->assertSame([], $this->getIds($client, $both.$public.'false'));
    }

    public function testSharedMediaBooleanCastingIsAppliedToHiddenMatchedOperations(): void
    {
        $client = self::createClient();
        $token = $this->getUserToken($client, 'user_admin');
        $publicFilter = '?mediaObjects.mediaObject.public=true';
        $collection = $this->apiRequest($client, 'GET', '/api/data/stratigraphic_units?itemsPerPage=100'.$publicFilter, ['token' => $token]);
        $this->assertSame(200, $collection->getStatusCode());
        $members = $collection->toArray()['member'];
        $siteIris = array_unique(array_column(array_column($members, 'site'), '@id'));

        $count = $this->apiRequest($client, 'GET', '/api/features/number_matched/stratigraphic_units'.$publicFilter, ['token' => $token]);
        $this->assertSame(200, $count->getStatusCode());
        $this->assertSame(count($siteIris), $count->toArray()['numberMatched']);

        foreach ([
            '/api/features/number_matched/stratigraphic_units',
            '/api/features/extent_matched/stratigraphic_units',
        ] as $path) {
            $valid = $this->apiRequest($client, 'GET', $path.$publicFilter, ['token' => $token]);
            $this->assertSame(200, $valid->getStatusCode());

            $invalid = $this->apiRequest($client, 'GET', $path.'?mediaObjects.mediaObject.public=invalid', ['token' => $token]);
            $this->assertSame(422, $invalid->getStatusCode());
        }
    }

    public function testSharedMediaBooleanOpenApiAndHydraTypes(): void
    {
        $client = self::createClient();
        $response = $client->request('GET', '/api/docs.jsonopenapi', [
            'headers' => ['Accept' => 'application/vnd.openapi+json'],
        ]);
        $this->assertSame(200, $response->getStatusCode());
        $spec = $response->toArray();

        foreach ([
            '/api/data/stratigraphic_units',
            '/api/data/archaeological_sites/{parentId}/stratigraphic_units',
            '/api/features/stratigraphic_units',
            '/api/features/export/stratigraphic_units',
            '/api/features/number_matched/stratigraphic_units',
            '/api/features/extent_matched/stratigraphic_units',
        ] as $path) {
            $matches = array_values(array_filter(
                $spec['paths'][$path]['get']['parameters'] ?? [],
                static fn (array $parameter): bool => 'mediaObjects.mediaObject.public' === $parameter['name'],
            ));
            $this->assertCount(1, $matches, sprintf('Expected one public media parameter on %s.', $path));
            $this->assertSame([
                'oneOf' => [
                    ['type' => 'string', 'enum' => ['true', 'false']],
                    ['type' => 'integer', 'enum' => [0, 1]],
                ],
            ], $matches[0]['schema']);
        }

        $collectionResponse = $this->apiRequest($client, 'GET', '/api/data/stratigraphic_units');
        $mappings = $collectionResponse->toArray()['search']['mapping'];
        $this->assertTrue(array_any($mappings, static fn (array $mapping): bool => 'mediaObjects.mediaObject.public' === $mapping['variable']));
    }

    public function testStratigraphicUnitMultiFieldSortRespectsRequestedOrder(): void
    {
        $client = self::createClient();
        $base = '/api/data/stratigraphic_units?itemsPerPage=100';
        $results = [];

        foreach (['year%5D=asc&order%5Bnumber', 'number%5D=asc&order%5Byear'] as $keys) {
            $response = $this->apiRequest($client, 'GET', $base.'&order%5B'.$keys.'%5D=asc');
            $this->assertSame(200, $response->getStatusCode());
            $members = $response->toArray()['member'];
            $this->assertNotEmpty($members);
            $sorted = $members;
            $fields = str_starts_with($keys, 'year') ? ['year', 'number'] : ['number', 'year'];
            usort($sorted, static fn (array $a, array $b) => [$a[$fields[0]], $a[$fields[1]]] <=> [$b[$fields[0]], $b[$fields[1]]]);
            $this->assertSame(array_column($sorted, 'id'), array_column($members, 'id'));
            $results[] = array_column($members, 'id');
        }

        $this->assertNotSame($results[0], $results[1]);
    }

    public function testStratigraphicUnitMultiFieldSortIgnoresInvalidAndUnknownParameters(): void
    {
        $client = self::createClient();
        $response = $this->apiRequest(
            $client,
            'GET',
            '/api/data/stratigraphic_units?itemsPerPage=100&order%5Bunknown%5D=asc&order%5Byear%5D=invalid&order%5Bnumber%5D=asc',
        );

        $this->assertSame(200, $response->getStatusCode());
        $members = $response->toArray()['member'];
        $numbers = array_column($members, 'number');
        $sortedNumbers = $numbers;
        sort($sortedNumbers);
        $this->assertSame($sortedNumbers, $numbers);
    }

    public function testStratigraphicUnitSortSupportsNestedProperties(): void
    {
        $client = self::createClient();
        $response = $this->apiRequest(
            $client,
            'GET',
            '/api/data/stratigraphic_units?itemsPerPage=100&order%5Bsite.code%5D=asc&order%5Byear%5D=asc',
        );

        $this->assertSame(200, $response->getStatusCode());
        $this->assertNotEmpty($response->toArray()['member']);
    }

    public function testMatchedFeatureFilterParametersMatchFeatureCollectionOpenApiSchema(): void
    {
        $client = self::createClient();
        $response = $client->request('GET', '/api/docs.jsonopenapi', [
            'headers' => ['Accept' => 'application/vnd.openapi+json'],
        ]);
        $this->assertSame(200, $response->getStatusCode());
        $spec = $response->toArray();
        $referencePath = '/api/features/stratigraphic_units';
        $referenceParameters = $spec['paths'][$referencePath]['get']['parameters'] ?? [];
        $expectedSchemas = [];

        foreach ($referenceParameters as $parameter) {
            $this->assertArrayNotHasKey($parameter['name'], $expectedSchemas, sprintf('Duplicate OpenAPI parameter %s on %s.', $parameter['name'], $referencePath));
            $expectedSchemas[$parameter['name']] = $parameter['schema'] ?? null;
        }
        unset($expectedSchemas['bbox']);
        ksort($expectedSchemas);

        foreach ([
            '/api/features/number_matched/stratigraphic_units',
            '/api/features/extent_matched/stratigraphic_units',
        ] as $path) {
            $actualParameters = $spec['paths'][$path]['get']['parameters'] ?? [];
            $actualSchemas = [];

            foreach ($actualParameters as $parameter) {
                $this->assertArrayNotHasKey($parameter['name'], $actualSchemas, sprintf('Duplicate OpenAPI parameter %s on %s.', $parameter['name'], $path));
                $actualSchemas[$parameter['name']] = $parameter['schema'] ?? null;
            }
            ksort($actualSchemas);

            $this->assertSame([], array_values(array_diff(array_keys($expectedSchemas), array_keys($actualSchemas))), sprintf('Missing matched-feature parameters on %s.', $path));
            $this->assertSame([], array_values(array_diff(array_keys($actualSchemas), array_keys($expectedSchemas))), sprintf('Unexpected matched-feature parameters on %s.', $path));
            $this->assertSame($expectedSchemas, $actualSchemas, sprintf('Matched-feature parameter schemas differ from the feature collection on %s.', $path));
        }
    }

    public function testStratigraphicUnitRequestedOrderParameterDocumentationVisibility(): void
    {
        $client = self::createClient();
        $response = $client->request('GET', '/api/docs.jsonopenapi', [
            'headers' => ['Accept' => 'application/vnd.openapi+json'],
        ]);
        $this->assertSame(200, $response->getStatusCode());
        $spec = $response->toArray();
        $orderKeys = [
            'order[id]',
            'order[area]',
            'order[building]',
            'order[year]',
            'order[number]',
            'order[site.code]',
            'order[codeView.code]',
            'order[chronologyLower]',
            'order[chronologyUpper]',
        ];

        foreach ([
            '/api/data/stratigraphic_units',
            '/api/data/archaeological_sites/{parentId}/stratigraphic_units',
            '/api/features/stratigraphic_units',
            '/api/features/export/stratigraphic_units',
            '/api/features/number_matched/stratigraphic_units',
            '/api/features/extent_matched/stratigraphic_units',
        ] as $path) {
            $parameters = $spec['paths'][$path]['get']['parameters'] ?? [];
            foreach ($orderKeys as $name) {
                $matches = array_values(array_filter($parameters, static fn (array $parameter): bool => $parameter['name'] === $name));
                $this->assertCount(1, $matches, sprintf('Expected one %s OpenAPI parameter on %s.', $name, $path));
                $this->assertSame('string', $matches[0]['schema']['type']);
                $this->assertSame(['asc', 'desc'], $matches[0]['schema']['enum']);
            }
        }

        foreach ([
            '/api/features/number_matched/stratigraphic_units',
            '/api/features/extent_matched/stratigraphic_units',
        ] as $path) {
            $result = $this->apiRequest($client, 'GET', $path.'?order%5Byear%5D=asc');
            $this->assertSame(200, $result->getStatusCode(), $path.' '.$result->getContent(false));
            $mappings = $result->toArray()['search']['mapping'] ?? [];
            $this->assertFalse(array_any($mappings, static fn (array $mapping): bool => in_array($mapping['variable'], $orderKeys, true)));

            $invalidDirection = $this->apiRequest($client, 'GET', $path.'?order%5Byear%5D=invalid');
            $this->assertSame(200, $invalidDirection->getStatusCode(), $path.' '.$invalidDirection->getContent(false));
        }

        foreach ([
            '/api/data/stratigraphic_units',
            '/api/data/archaeological_sites/1/stratigraphic_units',
        ] as $path) {
            $collection = $this->apiRequest($client, 'GET', $path);
            $this->assertSame(200, $collection->getStatusCode(), $path.' '.$collection->getContent(false));
            $mappings = $collection->toArray()['search']['mapping'];
            foreach ($orderKeys as $name) {
                $this->assertTrue(array_any($mappings, static fn (array $mapping): bool => $mapping['variable'] === $name), sprintf('Expected Hydra mapping for %s on %s.', $name, $path));
            }
        }

        $hiddenParameter = new RequestedOrderQueryParameter(property: 'year', openApi: false);
        $this->assertFalse($hiddenParameter->getOpenApi());
        $this->assertNull($hiddenParameter->getHydra());
        $this->assertSame(['type' => 'string'], $hiddenParameter->getSchema());
    }

    public function testStratigraphicUnitPartialSearchUsesLiteralWildcardsAndArrayValues(): void
    {
        $client = self::createClient();
        $connection = self::getContainer()->get('doctrine')->getConnection();
        $connection->executeStatement('UPDATE media_objects SET mime_type = ? WHERE id = 1', ['image/jpeg']);
        $connection->executeStatement('UPDATE media_objects SET mime_type = ? WHERE id = 3', ['image/png']);
        $base = '/api/data/stratigraphic_units?itemsPerPage=100'
            .'&mediaObjects.mediaObject.sha256%5B%5D=b6ad6d39efb46e117dd4df63b6dbd160785b6b73f8727992036f7231a1031ab2'
            .'&mediaObjects.mediaObject.sha256%5B%5D=d4cf61ec3086877b7845cecf1d2db8d6a1547c2f1569cb8679aaa2e57da24003';

        $this->assertSame([1, 3, 23, 25], $this->getIds($client, $base.'&mediaObjects.mediaObject.mimeType=IMAGE%2F'));
        $this->assertSame([], $this->getIds($client, $base.'&mediaObjects.mediaObject.mimeType=IMAGE%2Fj_eg'));
        $this->assertSame([], $this->getIds($client, $base.'&mediaObjects.mediaObject.mimeType=image%2F%25'));
        $this->assertSame(
            [1, 3, 23, 25],
            $this->getIds(
                $client,
                $base.'&mediaObjects.mediaObject.mimeType%5B%5D=IMAGE%2Fjpeg&mediaObjects.mediaObject.mimeType%5B%5D=image%2Fpng',
            ),
        );
    }

    public function testStratigraphicUnitPartialSearchAppliesToNumberMatchedOperation(): void
    {
        $client = self::createClient();
        $token = $this->getUserToken($client, 'user_editor');
        $response = $this->apiRequest(
            $client,
            'GET',
            '/api/features/number_matched/stratigraphic_units?mediaObjects.mediaObject.mimeType=not-a-real-mime-type',
            ['token' => $token],
        );

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame(0, $response->toArray()['numberMatched']);

        $filenameResponse = $this->apiRequest(
            $client,
            'GET',
            '/api/features/number_matched/stratigraphic_units?mediaObjects.mediaObject.originalFilename=not-a-real-filename',
            ['token' => $token],
        );
        $this->assertSame(200, $filenameResponse->getStatusCode());
        $this->assertSame(0, $filenameResponse->toArray()['numberMatched']);
    }

    public function testStratigraphicUnitNumericExactAndRanges(): void
    {
        $client = self::createClient();
        $connection = self::getContainer()->get('doctrine')->getConnection();
        $base = '/api/data/stratigraphic_units?itemsPerPage=100';
        $expected = array_map('intval', $connection->fetchFirstColumn('SELECT id FROM sus WHERE year = 2025 ORDER BY id'));
        $twoYearIds = array_map('intval', $connection->fetchFirstColumn('SELECT id FROM sus WHERE year IN (2025, 2026) ORDER BY id'));
        $from2026Ids = array_map('intval', $connection->fetchFirstColumn('SELECT id FROM sus WHERE year >= 2026 ORDER BY id'));
        $not2025Ids = array_map('intval', $connection->fetchFirstColumn('SELECT id FROM sus WHERE year != 2025 ORDER BY id'));
        $this->assertNotEmpty($expected);

        $this->assertSame($expected, $this->getIds($client, $base.'&year=2025'));
        $this->assertSame($twoYearIds, $this->getIds($client, $base.'&year%5B%5D=2025&year%5B%5D=2026'));
        $this->assertSame($expected, $this->getIds($client, $base.'&year%5Bbetween%5D=2025..2025'));
        $this->assertSame($expected, $this->getIds($client, $base.'&year%5Bgte%5D=2025&year%5Blte%5D=2025'));
        $this->assertSame($from2026Ids, $this->getIds($client, $base.'&year=2025&year%5Bgte%5D=2026'));
        $this->assertSame($expected, $this->getIds($client, $base.'&year%5Bgte%5D=2026&year=2025'));
        $this->assertSame($not2025Ids, $this->getIds($client, $base.'&year%5Bne%5D=2025'));
        $invalidRange = $this->apiRequest($client, 'GET', $base.'&year%5Bgte%5D=invalid');
        $this->assertSame(422, $invalidRange->getStatusCode());
    }

    public function testStratigraphicUnitNumberArrayMatchesExistingFixtureNumbers(): void
    {
        $client = self::createClient();
        $base = '/api/data/stratigraphic_units?itemsPerPage=100&number%5B%5D=';

        $this->assertSame([1], $this->getIds($client, $base.'101'));
        $this->assertSame([2], $this->getIds($client, $base.'102'));
        $this->assertSame([1, 2], $this->getIds($client, $base.'101&number%5B%5D=102'));
    }

    public function testIntegerRangeQueryParameterSupportsAliasesAndHiddenMetadata(): void
    {
        $parameter = new IntegerRangeQueryParameter(property: 'year', name: 'calendarYear');

        $this->assertSame(['type' => 'integer'], $parameter->getSchema());
        $this->assertSame(
            ['calendarYear', 'calendarYear[gt]', 'calendarYear[gte]', 'calendarYear[lt]', 'calendarYear[lte]', 'calendarYear[ne]', 'calendarYear[between]'],
            array_map(static fn ($entry): string => $entry->getName(), $parameter->getOpenApi()),
        );
        $this->assertFalse($parameter->getCastToNativeType());

        $sizeParameter = new IntegerRangeQueryParameter(property: 'mediaObjects.mediaObject.size');
        $this->assertSame(
            [
                'mediaObjects.mediaObject.size',
                'mediaObjects.mediaObject.size[gt]',
                'mediaObjects.mediaObject.size[gte]',
                'mediaObjects.mediaObject.size[lt]',
                'mediaObjects.mediaObject.size[lte]',
                'mediaObjects.mediaObject.size[ne]',
                'mediaObjects.mediaObject.size[between]',
            ],
            array_map(static fn ($entry): string => $entry->getName(), $sizeParameter->getOpenApi()),
        );

        $customOpenApi = new OpenApiParameter(name: 'custom', in: 'query');
        $customParameter = new IntegerRangeQueryParameter(property: 'year', openApi: $customOpenApi);
        $this->assertSame($customOpenApi, $customParameter->getOpenApi());

        $hiddenParameter = new IntegerRangeQueryParameter(property: 'year', openApi: false, hydra: false);
        $this->assertFalse($hiddenParameter->getOpenApi());
        $this->assertFalse($hiddenParameter->getHydra());
    }

    public function testChronologyLowerRangeOperatorsFilterResults(): void
    {
        $client = self::createClient();
        $connection = self::getContainer()->get('doctrine')->getConnection();
        $base = '/api/data/stratigraphic_units?itemsPerPage=100&chronologyLower';

        foreach ([
            'gt' => ['> 800', '800'],
            'gte' => ['>= 800', '800'],
            'lt' => ['< 800', '800'],
            'lte' => ['<= 800', '800'],
            'ne' => ['!= 800', '800'],
            'between' => ['BETWEEN 800 AND 900', '800..900'],
        ] as $operator => [$predicate, $value]) {
            $expected = array_map('intval', $connection->fetchFirstColumn('SELECT id FROM sus WHERE chronology_lower '.$predicate.' ORDER BY id'));
            $this->assertNotEmpty($expected, $operator);
            $this->assertSame($expected, $this->getIds($client, $base.'%5B'.$operator.'%5D='.$value), $operator);
        }
    }

    public function testStratigraphicUnitIntegerFiltersRejectNonIntegerValues(): void
    {
        $client = self::createClient();
        $base = '/api/data/stratigraphic_units?itemsPerPage=100&';

        foreach ([
            'number=10',
            'year%5B%5D=2025&year%5B%5D=2026',
            'year%5Bgte%5D=-2025',
            'number%5Bbetween%5D=-10..10',
            'number%5Bgt%5D=%2B10',
            'mediaObjects.mediaObject.size%5Bgte%5D=10',
            'chronologyLower=10',
            'chronologyLower%5Bgte%5D=10',
            'chronologyLower%5Bbetween%5D=10..20',
            'chronologyLower%5B%5D=10&chronologyLower%5B%5D=20',
            'chronologyLower%5Bgte%5D=-2025',
            'chronologyUpper%5Blte%5D=2025',
        ] as $query) {
            $response = $this->apiRequest($client, 'GET', $base.$query);
            $this->assertSame(200, $response->getStatusCode(), $query.' '.$response->getContent(false));
        }

        foreach ([
            'number=10.5',
            'number%5Bgte%5D=10.5',
            'year%5Blte%5D=1e3',
            'year%5Bbetween%5D=10..10.5',
            'number%5Bbetween%5D=10.5..20',
            'mediaObjects.mediaObject.size%5Bgte%5D=10.5',
            'mediaObjects.mediaObject.size%5Bbetween%5D=10..10.5',
            'mediaObjects.mediaObject.size%5Bgte%5D=2147483648',
            'chronologyLower%5Blte%5D=1e3',
            'chronologyLower=10.5',
            'chronologyLower=not-an-integer',
            'chronologyLower%5Bgte%5D=not-an-integer',
            'chronologyLower%5Bbetween%5D=10..10.5',
            'chronologyLower%5Bgte%5D=2147483648',
            'chronologyUpper%5Blte%5D=10.5',
            'chronologyUpper%5Bgte%5D=2147483648',
            'year%5Bgte%5D=2147483648',
            'year%5Blte%5D=-2147483649',
            'number%5B%5D=10.5',
        ] as $query) {
            $response = $this->apiRequest($client, 'GET', $base.$query);
            $this->assertSame(422, $response->getStatusCode(), $query.' '.$response->getContent(false));
        }

        foreach ([
            '/api/features/number_matched/stratigraphic_units?year%5Bgte%5D=10.5',
            '/api/features/extent_matched/stratigraphic_units?number%5Bbetween%5D=1..1.5',
            '/api/features/number_matched/stratigraphic_units?mediaObjects.mediaObject.size%5Bgte%5D=1.5',
            '/api/features/extent_matched/stratigraphic_units?chronologyLower%5Bgte%5D=10.5',
            '/api/features/number_matched/stratigraphic_units?chronologyUpper%5Bgte%5D=2147483648',
        ] as $url) {
            $response = $this->apiRequest($client, 'GET', $url);
            $this->assertSame(422, $response->getStatusCode(), $url.' '.$response->getContent(false));
        }

        foreach ([
            '/api/features/number_matched/stratigraphic_units?mediaObjects.mediaObject.size%5Bgte%5D=10',
            '/api/features/extent_matched/stratigraphic_units?mediaObjects.mediaObject.size%5Bgte%5D=10',
        ] as $url) {
            $response = $this->apiRequest($client, 'GET', $url);
            $this->assertSame(200, $response->getStatusCode(), $url.' '.$response->getContent(false));
        }
    }

    public function testStratigraphicUnitIntegerRangeOpenApiAndHydraParameters(): void
    {
        $client = self::createClient();
        $response = $client->request('GET', '/api/docs.jsonopenapi', [
            'headers' => ['Accept' => 'application/vnd.openapi+json'],
        ]);
        $this->assertSame(200, $response->getStatusCode());
        $spec = $response->toArray();

        foreach ([
            '/api/data/stratigraphic_units',
            '/api/data/archaeological_sites/{parentId}/stratigraphic_units',
            '/api/features/stratigraphic_units',
            '/api/features/export/stratigraphic_units',
            '/api/features/number_matched/stratigraphic_units',
            '/api/features/extent_matched/stratigraphic_units',
        ] as $path) {
            $matchingPaths = array_filter(array_keys($spec['paths']), static fn (string $candidate): bool => str_contains($candidate, 'stratigraphic_units'));
            $this->assertArrayHasKey($path, $spec['paths'], sprintf('Missing OpenAPI path %s; available StratigraphicUnit paths: %s', $path, implode(', ', $matchingPaths)));
            $parameters = $spec['paths'][$path]['get']['parameters'] ?? [];

            foreach (['chronologyLower' => 'integer', 'chronologyLower[]' => 'array'] as $name => $type) {
                $matches = array_values(array_filter($parameters, static fn (array $parameter): bool => $parameter['name'] === $name));
                $this->assertCount(1, $matches, sprintf('%s must have exactly one OpenAPI parameter on %s.', $name, $path));
                $this->assertSame($type, $matches[0]['schema']['type']);
            }

            foreach ([
                'mediaObjects.mediaObject.size' => 'integer',
                'mediaObjects.mediaObject.size[]' => 'array',
            ] as $name => $type) {
                $matches = array_values(array_filter($parameters, static fn (array $parameter): bool => $parameter['name'] === $name));
                $this->assertCount(1, $matches, sprintf('%s must have exactly one OpenAPI parameter on %s.', $name, $path));
                $this->assertSame($type, $matches[0]['schema']['type']);
                if ('array' === $type) {
                    $this->assertSame('integer', $matches[0]['schema']['items']['type']);
                }
            }

            foreach (['number', 'year', 'chronologyLower', 'chronologyUpper', 'mediaObjects.mediaObject.size'] as $property) {
                foreach (['gt', 'gte', 'lt', 'lte'] as $operator) {
                    $name = sprintf('%s[%s]', $property, $operator);
                    $matches = array_values(array_filter($parameters, static fn (array $parameter): bool => $parameter['name'] === $name));
                    $this->assertCount(1, $matches, sprintf('%s must have exactly one OpenAPI parameter on %s.', $name, $path));
                    $this->assertSame('integer', $matches[0]['schema']['type'], sprintf('%s must be documented as an integer on %s.', $name, $path));
                }

                $name = sprintf('%s[ne]', $property);
                $matches = array_values(array_filter($parameters, static fn (array $parameter): bool => $parameter['name'] === $name));
                $this->assertCount(1, $matches, sprintf('%s must have exactly one OpenAPI parameter on %s.', $name, $path));
                $this->assertSame('integer', $matches[0]['schema']['type'], sprintf('%s must be documented as an integer on %s.', $name, $path));

                $name = sprintf('%s[between]', $property);
                $matches = array_values(array_filter($parameters, static fn (array $parameter): bool => $parameter['name'] === $name));
                $this->assertCount(1, $matches, sprintf('%s must have exactly one OpenAPI parameter on %s.', $name, $path));
                $this->assertSame('string', $matches[0]['schema']['type'], sprintf('%s must remain a string on %s.', $name, $path));
            }
        }

        $collectionResponse = $this->apiRequest($client, 'GET', '/api/data/stratigraphic_units');
        $this->assertSame(200, $collectionResponse->getStatusCode());
        $mappings = $collectionResponse->toArray()['search']['mapping'];
        $this->assertFalse(array_any($mappings, static fn (array $mapping): bool => in_array($mapping['variable'], [
            'number[between]', 'number[gt]', 'number[gte]', 'number[lt]', 'number[lte]', 'number[ne]',
            'year[between]', 'year[gt]', 'year[gte]', 'year[lt]', 'year[lte]', 'year[ne]',
            'chronologyLower[between]', 'chronologyLower[gt]', 'chronologyLower[gte]', 'chronologyLower[lt]', 'chronologyLower[lte]', 'chronologyLower[ne]',
            'chronologyUpper[between]', 'chronologyUpper[gt]', 'chronologyUpper[gte]', 'chronologyUpper[lt]', 'chronologyUpper[lte]', 'chronologyUpper[ne]',
            'mediaObjects.mediaObject.size[between]', 'mediaObjects.mediaObject.size[gt]', 'mediaObjects.mediaObject.size[gte]',
            'mediaObjects.mediaObject.size[lt]', 'mediaObjects.mediaObject.size[lte]', 'mediaObjects.mediaObject.size[ne]',
        ], true)));
    }

    public function testInvalidNestedRangeDoesNotRestrictStratigraphicUnits(): void
    {
        $client = self::createClient();
        $base = '/api/data/stratigraphic_units?itemsPerPage=100';
        $response = $this->apiRequest($client, 'GET', $base.'&mediaObjects.mediaObject.size%5Bgte%5D=invalid');

        $this->assertSame(422, $response->getStatusCode());
    }

    public function testStratigraphicUnitUploadDateMetadataMarksComparisonsDeprecated(): void
    {
        $parameter = new DateTimeRangeQueryParameter(property: 'mediaObjects.mediaObject.uploadDate');
        $this->assertSame(['type' => 'string', 'format' => 'date-time'], $parameter->getSchema());

        $client = self::createClient();
        $openApiResponse = $client->request('GET', '/api/docs.jsonopenapi', [
            'headers' => ['Accept' => 'application/vnd.openapi+json'],
        ]);
        $this->assertSame(200, $openApiResponse->getStatusCode());
        $spec = $openApiResponse->toArray();
        $collectionPaths = [
            '/api/data/stratigraphic_units',
            '/api/data/archaeological_sites/{parentId}/stratigraphic_units',
            '/api/features/stratigraphic_units',
            '/api/features/export/stratigraphic_units',
            '/api/features/number_matched/stratigraphic_units',
            '/api/features/extent_matched/stratigraphic_units',
        ];
        $operators = ['gt', 'gte', 'lt', 'lte', 'ne'];

        foreach ($collectionPaths as $path) {
            $parameters = $spec['paths'][$path]['get']['parameters'] ?? [];
            $names = array_column($parameters, 'name');
            $root = array_values(array_filter($parameters, static fn (array $candidate): bool => 'mediaObjects.mediaObject.uploadDate' === $candidate['name']));
            $this->assertCount(1, $root, sprintf('Expected one uploadDate parameter on %s.', $path));
            $this->assertSame('date-time', $root[0]['schema']['format']);

            foreach ($operators as $operator) {
                $name = sprintf('mediaObjects.mediaObject.uploadDate[%s]', $operator);
                $matches = array_values(array_filter($parameters, static fn (array $candidate): bool => $name === $candidate['name']));
                $this->assertCount(1, $matches, sprintf('Expected one %s parameter on %s.', $name, $path));
                $this->assertTrue($matches[0]['deprecated'], sprintf('Expected %s to be deprecated on %s.', $name, $path));
                $this->assertSame('date-time', $matches[0]['schema']['format']);
            }

            $this->assertNotContains('mediaObjects.mediaObject.uploadDate[between]', $names);
        }

        foreach ([
            '/api/data/stratigraphic_units',
            '/api/data/archaeological_sites/1/stratigraphic_units',
        ] as $path) {
            $response = $this->apiRequest($client, 'GET', $path);
            $this->assertSame(200, $response->getStatusCode());
            $mappings = array_column($response->toArray()['search']['mapping'], 'variable');
            $this->assertContains('mediaObjects.mediaObject.uploadDate', $mappings);
            foreach ($operators as $operator) {
                $this->assertNotContains(sprintf('mediaObjects.mediaObject.uploadDate[%s]', $operator), $mappings);
            }
        }
    }

    public function testSharedMediaUploadDateExactAndComparisonSearch(): void
    {
        $client = self::createClient();
        $connection = self::getContainer()->get('doctrine')->getConnection();
        $firstDateValue = (string) $connection->fetchOne('SELECT upload_date FROM media_objects WHERE id = 1');
        $secondDateValue = (string) $connection->fetchOne('SELECT upload_date FROM media_objects WHERE id = 3');
        $firstDate = rawurlencode($firstDateValue);
        $secondDate = rawurlencode($secondDateValue);
        $firstSha = 'b6ad6d39efb46e117dd4df63b6dbd160785b6b73f8727992036f7231a1031ab2';
        $secondSha = 'd4cf61ec3086877b7845cecf1d2db8d6a1547c2f1569cb8679aaa2e57da24003';
        $base = '/api/data/stratigraphic_units?itemsPerPage=100&mediaObjects.mediaObject.sha256%5B%5D='.$firstSha.'&mediaObjects.mediaObject.sha256%5B%5D='.$secondSha;
        $expectedFromFirstDate = array_map('intval', $connection->fetchFirstColumn(
            'SELECT DISTINCT su.item_id FROM media_object_stratigraphic_units su JOIN media_objects mo ON mo.id = su.media_object_id WHERE mo.sha256 IN (?, ?) AND mo.upload_date >= ? ORDER BY su.item_id',
            [$firstSha, $secondSha, $firstDateValue],
        ));

        $this->assertSame([1, 23], $this->getIds($client, $base.'&mediaObjects.mediaObject.uploadDate='.$firstDate));
        $this->assertSame(
            [1, 3, 23, 25],
            $this->getIds($client, $base.'&mediaObjects.mediaObject.uploadDate%5B%5D='.$firstDate.'&mediaObjects.mediaObject.uploadDate%5B%5D='.$secondDate),
        );
        $this->assertSame($expectedFromFirstDate, $this->getIds($client, $base.'&mediaObjects.mediaObject.uploadDate%5Bgte%5D='.$firstDate));

        $isoDate = rawurlencode((new \DateTimeImmutable($firstDateValue))->format(\DateTimeInterface::ATOM));
        $this->assertSame([1, 23], $this->getIds($client, $base.'&mediaObjects.mediaObject.uploadDate='.$isoDate));

        foreach (['gt' => '>', 'gte' => '>=', 'lt' => '<', 'lte' => '<=', 'ne' => '<>'] as $operator => $sqlOperator) {
            $boundDate = in_array($operator, ['lt', 'lte'], true) ? $secondDateValue : $firstDateValue;
            $expected = array_map('intval', $connection->fetchFirstColumn(
                'SELECT DISTINCT su.item_id FROM media_object_stratigraphic_units su JOIN media_objects mo ON mo.id = su.media_object_id WHERE mo.sha256 IN (?, ?) AND mo.public = true AND mo.upload_date '.$sqlOperator.' ? ORDER BY su.item_id',
                [$firstSha, $secondSha, $boundDate],
            ));

            $this->assertSame(
                $expected,
                $this->getIds($client, $base.'&mediaObjects.mediaObject.uploadDate%5B'.$operator.'%5D='.rawurlencode($boundDate)),
                sprintf('Unexpected result for uploadDate[%s].', $operator),
            );
        }

        foreach ([
            'mediaObjects.mediaObject.uploadDate%5Bgte%5D=not-a-date',
            'mediaObjects.mediaObject.uploadDate%5Bgte%5D=2024-02-31%2000%3A00%3A00',
            'mediaObjects.mediaObject.uploadDate%5Bbetween%5D='.rawurlencode($firstDateValue.'..'.$secondDateValue),
        ] as $invalidQuery) {
            $response = $this->apiRequest($client, 'GET', $base.'&'.$invalidQuery);
            $this->assertSame(422, $response->getStatusCode(), $invalidQuery.' '.$response->getContent(false));
        }
    }

    public function testStratigraphicUnitUploadDateFilterRemainsActiveOnMatchedOperations(): void
    {
        $client = self::createClient();
        $connection = self::getContainer()->get('doctrine')->getConnection();
        $dateValue = (string) $connection->fetchOne('SELECT upload_date FROM media_objects WHERE id = 1');
        $firstSha = 'b6ad6d39efb46e117dd4df63b6dbd160785b6b73f8727992036f7231a1031ab2';
        $secondSha = 'd4cf61ec3086877b7845cecf1d2db8d6a1547c2f1569cb8679aaa2e57da24003';
        $filter = 'mediaObjects.mediaObject.sha256%5B%5D='.$firstSha
            .'&mediaObjects.mediaObject.sha256%5B%5D='.$secondSha
            .'&mediaObjects.mediaObject.uploadDate%5Bgte%5D='.rawurlencode($dateValue);
        $expectedSites = $connection->fetchFirstColumn(
            'SELECT DISTINCT su.site_id FROM media_object_stratigraphic_units link JOIN media_objects mo ON mo.id = link.media_object_id JOIN sus su ON su.id = link.item_id WHERE mo.sha256 IN (?, ?) AND mo.public = true AND mo.upload_date >= ? ORDER BY su.site_id',
            [$firstSha, $secondSha, $dateValue],
        );
        $token = $this->getUserToken($client, 'user_admin');

        $collection = $this->apiRequest(
            $client,
            'GET',
            '/api/data/stratigraphic_units?itemsPerPage=100&'.$filter,
            ['token' => $token],
        );
        $this->assertSame(200, $collection->getStatusCode(), $collection->getContent(false));
        $siteIris = array_unique(array_column(array_column($collection->toArray()['member'], 'site'), '@id'));
        $this->assertSame(count($expectedSites), count($siteIris));

        $numberMatched = $this->apiRequest(
            $client,
            'GET',
            '/api/features/number_matched/stratigraphic_units?'.$filter,
            ['token' => $token],
        );
        $this->assertSame(200, $numberMatched->getStatusCode(), $numberMatched->getContent(false));
        $this->assertSame(count($expectedSites), $numberMatched->toArray()['numberMatched']);

        $extentMatched = $this->apiRequest(
            $client,
            'GET',
            '/api/features/extent_matched/stratigraphic_units?'.$filter,
            ['token' => $token],
        );
        $this->assertSame(200, $extentMatched->getStatusCode(), $extentMatched->getContent(false));
        $this->assertArrayHasKey('extent', $extentMatched->toArray());
    }

    public function testStratigraphicUnitGrantedIsOptionalAndUserSensitive(): void
    {
        $client = self::createClient();
        $base = '/api/data/stratigraphic_units?itemsPerPage=100';
        $all = $this->getIds($client, $base);
        $this->assertNotEmpty($all);
        $this->assertSame([], $this->getIds($client, $base.'&granted=true'));
        $this->assertSame($all, $this->getIds($client, $base.'&granted=false'));

        $token = $this->getUserToken($client, 'user_admin');
        $this->assertSame($this->getIds($client, $base, $token), $this->getIds($client, $base.'&granted=true', $token));
    }

    public function testSharedAnalysisYearExactAndRangesUseTheSameKey(): void
    {
        $client = self::createClient();
        $base = '/api/data/zoo/bones?itemsPerPage=100';
        $year = '&analyses.analysis.year';
        $exact = $this->getIds($client, $base.$year.'=2025');
        $this->assertNotEmpty($exact);
        $this->assertSame($exact, $this->getIds($client, $base.$year.'%5Bbetween%5D=2025..2025'));
        $this->assertSame($exact, $this->getIds($client, $base.$year.'%5Bgte%5D=2025'.$year.'%5Blte%5D=2025'));
        $this->assertSame($exact, $this->getIds($client, $base.$year.'%5Bgte%5D=2026'.$year.'=2025'));
        $this->assertSame($this->getIds($client, $base.$year.'%5Bgte%5D=2026'), $this->getIds($client, $base.$year.'=2025'.$year.'%5Bgte%5D=2026'));
        $connection = self::getContainer()->get('doctrine')->getConnection();
        $notEqual = array_map('intval', $connection->fetchFirstColumn(
            'SELECT DISTINCT j.subject_id FROM analysis_zoo_bones j JOIN analyses a ON a.id = j.analysis_id WHERE a.year <> ? ORDER BY j.subject_id',
            [2025],
        ));
        $this->assertSame($notEqual, $this->getIds($client, $base.$year.'%5Bne%5D=2025'));
        $response = $this->apiRequest($client, 'GET', $base.$year.'%5Bgte%5D=invalid');
        $this->assertSame(422, $response->getStatusCode(), $response->getContent(false));
    }

    private function getIds(Client $client, string $url, ?string $token = null): array
    {
        $response = $this->apiRequest($client, 'GET', $url, null === $token ? [] : ['token' => $token]);
        $this->assertSame(200, $response->getStatusCode(), $url.' '.$response->getContent(false));

        $ids = array_column($response->toArray()['member'], 'id');
        sort($ids);

        return $ids;
    }
}
