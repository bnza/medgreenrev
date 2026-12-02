<?php

namespace App\Tests\Functional\Api\Resource\Filter\Metadata;

use ApiPlatform\Symfony\Bundle\Test\Client;
use App\Tests\Functional\AbstractApiTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

class MediaObjectSubresourceFiltersTest extends AbstractApiTestCase
{
    private Client $client;

    protected function setUp(): void
    {
        parent::setUp();
        static::$alwaysBootKernel = false;
        $this->parameterBag = self::getContainer()->get(ParameterBagInterface::class);
        $this->client = static::createClient();
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function pathVariablesProvider(): \Generator
    {
        $datasets = [
            '/api/data/stratigraphic_units' => [
                'exists[mediaObjects.mediaObject.description]',
                'mediaObjects.mediaObject.description',
                'mediaObjects.mediaObject.mimeType',
                'mediaObjects.mediaObject.originalFilename',
                'mediaObjects.mediaObject.public',
                'mediaObjects.mediaObject.type[]',
            ],
        ];

        foreach ($datasets as $path => $variables) {
            // Note: $path is used as dataset name AND passed as first argument
            yield $path => [$path, $variables];
        }
    }

    #[DataProvider('pathVariablesProvider')]
    public function testAnalysisContextBotanyQueryParams(string $path, array $variables): void
    {
        $client = self::createClient();

        // Test with various truthy values
        $response = $this->apiRequest($client, 'GET', $path);

        $this->assertSame(200, $response->getStatusCode());

        $mappings = $response->toArray()['search']['mapping'];
        foreach ($variables as $variable) {
            $this->assertTrue(array_any($mappings, fn ($mapping) => $mapping['variable'] === $variable), sprintf('Mapping for variable "%s" not found.', $variable));
        }
    }
}
