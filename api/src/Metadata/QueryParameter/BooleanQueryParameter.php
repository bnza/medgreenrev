<?php

namespace App\Metadata\QueryParameter;

use ApiPlatform\Doctrine\Orm\Filter\ExactFilter;
use ApiPlatform\Metadata\QueryParameter;
use ApiPlatform\OpenApi\Model\Parameter as OpenApiParameter;

/**
 * Defines a Boolean query parameter whose OpenAPI schema documents its accepted query-string representations.
 */
final class BooleanQueryParameter extends QueryParameter
{
    public function __construct(
        string $property,
        ?string $name = null,
        OpenApiParameter|false|null $openApi = null,
        ?false $hydra = null,
    ) {
        parent::__construct(
            schema: ['type' => 'boolean'],
            openApi: $openApi ?? new OpenApiParameter(
                name: $name ?? $property,
                in: 'query',
                schema: [
                    'oneOf' => [
                        ['type' => 'string', 'enum' => ['true', 'false']],
                        ['type' => 'integer', 'enum' => [0, 1]],
                    ],
                ],
            ),
            filter: new ExactFilter(),
            property: $property,
            hydra: $hydra,
            castToNativeType: true,
        );
    }
}
