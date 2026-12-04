<?php

namespace App\Tests\Functional\Api\Resource\Filter\Metadata;

use ApiPlatform\Test\Client;
use App\Tests\Functional\AbstractApiTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

class AnalysisSubresourceFiltersTest extends AbstractApiTestCase
{
    private Client $client;

    protected function setUp(): void
    {
        parent::setUp();
        static::$alwaysBootKernel = false;
        $this->parameterBag = self::getContainer()->get(ParameterBagInterface::class);
        $this->client = static::createClient();
    }

    public static function pathVariablesProvider(): \Generator
    {
        $datasets = [
            '/api/data/analyses/contexts/botany' => [
                'analysis.createdBy.email[]',
                'analysis.identifier',
                'analysis.laboratory',
                'analysis.responsible',
                'analysis.status[]',
                'analysis.summary',
                'analysis.type[]',
                'analysis.year[]',
                'analysis.year[between]',
                'analysis.year[gt]',
                'analysis.year[gte]',
                'analysis.year[lt]',
                'analysis.year[lte]',
                'exists[analysis.laboratory]',
                'exists[analysis.responsible]',
                'exists[analysis.summary]',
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
        $openApiResponse = $client->request('GET', '/api/docs.jsonopenapi', ['headers' => ['Accept' => 'application/vnd.openapi+json']]);
        $this->assertSame(200, $openApiResponse->getStatusCode());
        $parameters = $openApiResponse->toArray()['paths'][$path]['get']['parameters'];
        foreach ($variables as $variable) {
            if (preg_match('/^analysis\.year\[(between|gt|gte|lt|lte)\]$/', $variable, $matches)) {
                $entries = array_values(array_filter($parameters, static fn (array $parameter): bool => $parameter['name'] === $variable));
                $this->assertCount(1, $entries, $variable);
                $this->assertSame('between' === $matches[1] ? 'string' : 'integer', $entries[0]['schema']['type']);
                $this->assertFalse(array_any($mappings, fn ($mapping) => $mapping['variable'] === $variable));
                continue;
            }
            $this->assertTrue(array_any($mappings, fn ($mapping) => $mapping['variable'] === $variable), sprintf('Mapping for variable "%s" not found.', $variable));
        }
    }
}
