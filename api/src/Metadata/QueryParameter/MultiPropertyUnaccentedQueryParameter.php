<?php

namespace App\Metadata\QueryParameter;

use ApiPlatform\Metadata\QueryParameter;
use App\Doctrine\Filter\Parameter\MultiPropertyUnaccentedParameterFilter;

final class MultiPropertyUnaccentedQueryParameter extends QueryParameter
{
    public function __construct(string $property, array $properties)
    {
        parent::__construct(
            schema: ['type' => 'string'],
            filter: new MultiPropertyUnaccentedParameterFilter(),
            property: $property,
            description: 'Case-insensitive, accent-insensitive contains search across the configured properties.',
            filterContext: ['properties' => $properties],
        );
    }
}
