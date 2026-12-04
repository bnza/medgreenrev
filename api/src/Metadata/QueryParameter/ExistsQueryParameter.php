<?php

namespace App\Metadata\QueryParameter;

use ApiPlatform\Doctrine\Orm\Filter\ExistsFilter;
use ApiPlatform\Metadata\QueryParameter;
use ApiPlatform\OpenApi\Model\Parameter as OpenApiParameter;

final class ExistsQueryParameter extends QueryParameter
{
    public function __construct(
        string $property,
        OpenApiParameter|false|null $openApi = null,
        ?false $hydra = null,
    ) {
        parent::__construct(
            schema: ['type' => 'boolean'],
            openApi: $openApi,
            filter: new ExistsFilter(properties: [$property => null]),
            property: $property,
            hydra: $hydra,
        );
    }
}
