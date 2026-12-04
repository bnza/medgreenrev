<?php

namespace App\Entity\Vocabulary\Analysis;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\QueryParameter;
use App\Doctrine\Filter\SearchHierarchicalVocabularyFilter;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity]
#[ORM\Table(
    name: 'analysis_types',
    schema: 'vocabulary'
)]
#[ORM\UniqueConstraint(columns: ['type_group', 'value'])]
#[ApiResource(
    shortName: 'VocAnalysisType',
    operations: [
        new GetCollection(
            uriTemplate: '/analysis/types',
            order: ['group' => 'ASC', 'value' => 'ASC'],
            parameters: [
                'search' => new QueryParameter(
                    filter: new SearchHierarchicalVocabularyFilter(),
                    property: 'search',
                ),
            ],
        ),
        new Get(
            uriTemplate: '/analysis/types/{id}',
        ),
    ],
    routePrefix: 'vocabulary',
    paginationEnabled: false
)]
class Type
{
    #[ORM\Id,
        ORM\Column(type: 'smallint')]
    #[ApiProperty(required: true)]
    public int $id;

    #[ORM\Column(name: 'code', type: 'string')]
    #[Groups([
        'analysis:acl:read',
        'analysis:export',
    ])]
    public string $code;

    #[ORM\Column(name: 'type_group', type: 'string')]
    #[Groups([
        'analysis:acl:read',
        'analysis:export',
    ])]
    public string $group;

    #[ORM\Column(type: 'string')]
    #[Groups([
        'abs_dating_analysis:read',
        'analysis:acl:read',
        'analysis:export',
    ])]
    #[ApiProperty(required: true)]
    public string $value;
}
