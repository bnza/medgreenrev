<?php

namespace App\Metadata\QueryParameter;

use ApiPlatform\Metadata\QueryParameter;
use App\Doctrine\Filter\Parameter\DynamicCollectionOrderParameterFilter;

final class DynamicCollectionOrderQueryParameter extends QueryParameter
{
    public function __construct(string $property, string $lowerProperty, string $upperProperty)
    {
        parent::__construct(
            schema: ['type' => 'string'],
            filter: new DynamicCollectionOrderParameterFilter(),
            property: $property,
            filterContext: ['lowerProperty' => $lowerProperty, 'upperProperty' => $upperProperty],
        );
    }
}
