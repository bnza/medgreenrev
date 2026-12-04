<?php

namespace App\Metadata\QueryParameter;

use ApiPlatform\Metadata\QueryParameter;

final class ArrayQueryParameter extends QueryParameter
{
    /**
     * @param array<string, mixed> $itemsSchema the item schema must match the query value type for the mapped property
     */
    public function __construct(
        string $property,
        array $itemsSchema = ['type' => 'string'],
    ) {
        parent::__construct(
            schema: ['type' => 'array', 'items' => $itemsSchema],
            property: $property,
            constraints: [],
        );
    }
}
