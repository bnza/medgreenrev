<?php

namespace App\Metadata\QueryParameter;

use ApiPlatform\Metadata\QueryParameter;
use ApiPlatform\OpenApi\Model\Parameter as OpenApiParameter;
use App\Doctrine\Filter\Parameter\GrantedParentStratigraphicUnitParameterFilter;

final class GrantedParentStratigraphicUnitQueryParameter extends QueryParameter
{
    public function __construct(
        string $resourceLabel = 'individuals',
        OpenApiParameter|false|null $openApi = null,
        ?false $hydra = null,
    ) {
        parent::__construct(
            schema: ['type' => 'string'],
            openApi: $openApi,
            filter: GrantedParentStratigraphicUnitParameterFilter::class,
            property: 'stratigraphicUnit',
            description: sprintf(
                'When enabled, filters %s to sites where the current user has privileges. Anonymous users receive no results; administrators are not restricted by this filter. An absent or false value leaves results unfiltered. This is a query filter, not an authorization control.',
                $resourceLabel,
            ),
            hydra: $hydra,
        );
    }
}
