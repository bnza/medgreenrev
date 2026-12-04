<?php

namespace App\Metadata\QueryParameter;

use ApiPlatform\Metadata\QueryParameter;
use ApiPlatform\OpenApi\Model\Parameter as OpenApiParameter;
use App\Doctrine\Filter\Parameter\BitmapParameterFilter;

final class BitmapQueryParameter extends QueryParameter
{
    public function __construct(
        string $property,
        ?false $hydra = null,
    ) {
        parent::__construct(
            schema: ['type' => 'object', 'properties' => ['and' => ['type' => 'integer'], 'any' => ['type' => 'integer']]],
            openApi: [
                new OpenApiParameter(name: "{$property}[and]", in: 'query', schema: ['type' => 'integer'], allowEmptyValue: true, explode: false, allowReserved: false, example: 5),
                new OpenApiParameter(name: "{$property}[any]", in: 'query', schema: ['type' => 'integer'], allowEmptyValue: true, explode: false, allowReserved: false, example: 3),
            ],
            filter: new BitmapParameterFilter(),
            property: $property,
            hydra: $hydra,
        );
    }
}
