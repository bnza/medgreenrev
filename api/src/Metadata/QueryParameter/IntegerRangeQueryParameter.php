<?php

namespace App\Metadata\QueryParameter;

use ApiPlatform\Doctrine\Orm\Filter\ChainFilter;
use ApiPlatform\Doctrine\Orm\Filter\ComparisonFilter;
use ApiPlatform\Doctrine\Orm\Filter\ExactFilter;
use ApiPlatform\Metadata\QueryParameter;
use ApiPlatform\OpenApi\Model\Parameter as OpenApiParameter;
use App\Validator\NumericRangeQueryParameterValidator;
use Symfony\Component\Validator\Constraints as Assert;

final class IntegerRangeQueryParameter extends QueryParameter
{
    public function __construct(
        string $property,
        ?string $name = null,
        OpenApiParameter|false|null $openApi = null,
        ?false $hydra = null,
    ) {
        parent::__construct(
            schema: ['type' => 'integer'],
            openApi: $openApi ?? self::openApiParameters($name ?? $property),
            filter: new ChainFilter([new ExactFilter(), new ComparisonFilter(new ExactFilter())]),
            property: $property,
            hydra: $hydra,
            constraints: [new Assert\Callback([NumericRangeQueryParameterValidator::class, 'validate'])],
            castToNativeType: false,
        );
    }

    private static function openApiParameters(string $name): array
    {
        $parameters = [new OpenApiParameter(name: $name, in: 'query', schema: ['type' => 'integer'])];

        foreach (['gt', 'gte', 'lt', 'lte', 'ne'] as $operator) {
            $parameters[] = new OpenApiParameter(name: "{$name}[{$operator}]", in: 'query', schema: ['type' => 'integer']);
        }

        $parameters[] = new OpenApiParameter(name: "{$name}[between]", in: 'query', schema: ['type' => 'string']);

        return $parameters;
    }
}
