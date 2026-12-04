<?php

namespace App\Metadata\QueryParameter;

use ApiPlatform\Metadata\QueryParameter;
use App\Doctrine\Filter\Parameter\SearchSiteAndIdParameterFilter;

final class SearchSiteAndIdQueryParameter extends QueryParameter
{
    public function __construct(string $property = 'id')
    {
        parent::__construct(
            schema: ['type' => 'string'],
            filter: new SearchSiteAndIdParameterFilter(),
            property: $property,
            description: 'Search by site-code and identifier suffixes; up to two terms are combined with AND.',
        );
    }
}