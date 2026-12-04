<?php

namespace App\Metadata\QueryParameter;

use ApiPlatform\Metadata\QueryParameter;
use ApiPlatform\OpenApi\Model\Parameter as OpenApiParameter;
use App\Doctrine\Filter\Parameter\BoneEndsPreservedParameterFilter;
use App\State\ParameterProvider\BoneEndsPreservedParameterProvider;

final class BoneEndsPreservedQueryParameter extends QueryParameter
{
    public function __construct(
        string $property,
        ?false $hydra = null,
    ) {
        $valueSchema = ['oneOf' => [['type' => 'integer'], ['type' => 'string', 'format' => 'iri-reference']]];

        parent::__construct(
            schema: $valueSchema,
            openApi: [
                new OpenApiParameter(name: $property, in: 'query', description: 'Exact ID or IRI of the preserved bone ends.', schema: $valueSchema, allowEmptyValue: true),
                new OpenApiParameter(name: "{$property}[and]", in: 'query', description: 'Match all bits in the ID or IRI mask.', schema: $valueSchema, allowEmptyValue: true),
                new OpenApiParameter(name: "{$property}[any]", in: 'query', description: 'Match any bit in the ID or IRI mask.', schema: $valueSchema, allowEmptyValue: true),
            ],
            provider: BoneEndsPreservedParameterProvider::class,
            filter: new BoneEndsPreservedParameterFilter(),
            property: $property,
            hydra: $hydra,
            constraints: [],
            castToArray: false,
        );
    }
}