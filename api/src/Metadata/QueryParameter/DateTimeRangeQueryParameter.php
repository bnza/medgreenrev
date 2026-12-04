<?php

namespace App\Metadata\QueryParameter;

use ApiPlatform\Doctrine\Orm\Filter\ChainFilter;
use ApiPlatform\Doctrine\Orm\Filter\ComparisonFilter;
use ApiPlatform\Doctrine\Orm\Filter\ExactFilter;
use ApiPlatform\Metadata\QueryParameter;
use ApiPlatform\OpenApi\Model\Parameter as OpenApiParameter;
use App\Validator\DateTimeRangeQueryParameterValidator;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Defines transitional date-time exact and comparison parameters before migration to DateFilter.
 */
final class DateTimeRangeQueryParameter extends QueryParameter
{
    public function __construct(
        string $property,
        ?string $name = null,
        OpenApiParameter|false|null $openApi = null,
        ?false $hydra = null,
    ) {
        parent::__construct(
            schema: ['type' => 'string', 'format' => 'date-time'],
            openApi: $openApi ?? self::openApiParameters($name ?? $property),
            filter: new ChainFilter([new ExactFilter(), new ComparisonFilter(new ExactFilter())]),
            property: $property,
            hydra: $hydra,
            constraints: [new Assert\Callback([DateTimeRangeQueryParameterValidator::class, 'validate'])],
            castToArray: false,
        );
    }

    /**
     * @return OpenApiParameter[]
     */
    private static function openApiParameters(string $name): array
    {
        $parameters = [new OpenApiParameter(name: $name, in: 'query', schema: ['type' => 'string', 'format' => 'date-time'])];

        foreach (['gt', 'gte', 'lt', 'lte', 'ne'] as $operator) {
            $parameters[] = new OpenApiParameter(
                name: "{$name}[{$operator}]",
                in: 'query',
                deprecated: true,
                schema: ['type' => 'string', 'format' => 'date-time'],
            );
        }

        return $parameters;
    }
}
