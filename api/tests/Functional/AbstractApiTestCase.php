<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use ApiPlatform\Symfony\Bundle\Test\ApiTestCase;
use App\Tests\Functional\Api\ApiTestProviderTrait;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

abstract class AbstractApiTestCase extends ApiTestCase
{
    use ApiTestRequestTrait;
    use ApiTestProviderTrait;

    protected ?ParameterBagInterface $parameterBag = null;

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        static::$alwaysBootKernel = false;
        $this->parameterBag = self::getContainer()->get(ParameterBagInterface::class);
    }

    #[\Override]
    protected function tearDown(): void
    {
        $this->parameterBag = null;
        parent::tearDown();
    }

    /**
     * Assert that the HTTP response has the expected status code.
     */
    protected function assertResponseStatus(ResponseInterface $response, int $expectedStatusCode, string $message = ''): void
    {
        $this->assertSame($expectedStatusCode, $response->getStatusCode(), $message);
    }

    /**
     * Assert that the response array contains ACL information.
     */
    protected function assertAclPresent(array $responseArray): void
    {
        $this->assertArrayHasKey('_acl', $responseArray);
        $this->assertIsArray($responseArray['_acl']);
    }

    /**
     * Assert specific ACL permission flags on an item or collection response.
     */
    protected function assertAclPermissions(
        array $responseArray,
        ?bool $canRead = null,
        ?bool $canUpdate = null,
        ?bool $canDelete = null,
        ?bool $canCreate = null,
    ): void {
        $this->assertAclPresent($responseArray);
        $acl = $responseArray['_acl'];

        if (null !== $canRead) {
            $this->assertArrayHasKey('canRead', $acl);
            $this->assertSame($canRead, $acl['canRead'], 'ACL canRead mismatch');
        }
        if (null !== $canUpdate) {
            $this->assertArrayHasKey('canUpdate', $acl);
            $this->assertSame($canUpdate, $acl['canUpdate'], 'ACL canUpdate mismatch');
        }
        if (null !== $canDelete) {
            $this->assertArrayHasKey('canDelete', $acl);
            $this->assertSame($canDelete, $acl['canDelete'], 'ACL canDelete mismatch');
        }
        if (null !== $canCreate) {
            $this->assertArrayHasKey('canCreate', $acl);
            $this->assertSame($canCreate, $acl['canCreate'], 'ACL canCreate mismatch');
        }
    }

    /**
     * Assert collection member count in a hydra/json-ld response.
     */
    protected function assertMemberCount(int $expectedCount, array $responseArray): void
    {
        $this->assertArrayHasKey('member', $responseArray);
        $this->assertCount($expectedCount, $responseArray['member']);
    }

    /**
     * Assert Hydra error response with status code and optional message substring.
     */
    protected function assertHydraError(ResponseInterface $response, int $expectedStatusCode, ?string $messageContains = null): array
    {
        $this->assertSame($expectedStatusCode, $response->getStatusCode());
        $payload = $response->toArray(false);

        if (null !== $messageContains) {
            $description = $payload['hydra:description'] ?? $payload['description'] ?? $payload['detail'] ?? '';
            $this->assertStringContainsString($messageContains, $description);
        }

        return $payload;
    }

    /**
     * Retrieve the IRI of a vocabulary item by vocabulary name and index.
     */
    protected function getVocabularyIri(string|array $vocabulary, int $index = 0): string
    {
        $vocabularies = $this->getVocabulary($vocabulary);
        $this->assertNotEmpty($vocabularies, sprintf('Vocabulary "%s" is empty.', is_array($vocabulary) ? implode('/', $vocabulary) : $vocabulary));
        $this->assertArrayHasKey($index, $vocabularies);
        $this->assertArrayHasKey('@id', $vocabularies[$index]);

        return $vocabularies[$index]['@id'];
    }

    /**
     * Generate standard payload for ArchaeologicalSite creation.
     */
    protected function buildSitePayload(array $overrides = []): array
    {
        return array_merge([
            'code' => $this->generateRandomSiteCode(),
            'name' => 'Test ArchaeologicalSite '.uniqid(),
            'description' => 'Test ArchaeologicalSite description '.uniqid(),
            'region' => $this->getVocabularyIri('regions'),
            'n' => 10,
            'e' => 20,
        ], $overrides);
    }

    /**
     * Generate standard payload for SamplingSite creation.
     */
    protected function buildSamplingSitePayload(array $overrides = []): array
    {
        return array_merge([
            'code' => $this->generateRandomSamplingSiteCode(),
            'name' => 'Test SamplingSite '.uniqid(),
            'description' => 'Test SamplingSite description '.uniqid(),
            'region' => $this->getVocabularyIri('regions'),
            'n' => 10,
            'e' => 20,
        ], $overrides);
    }
}
