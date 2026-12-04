<?php

namespace App\Entity\Vocabulary\MediaObject;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\QueryParameter;
use App\Doctrine\Filter\SearchHierarchicalVocabularyFilter;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(
    name: 'media_object_types',
    schema: 'vocabulary'
)]
#[ORM\UniqueConstraint(columns: ['type_group', 'value'])]
#[ApiResource(
    shortName: 'VocMediaObjectType',
    operations: [
        new GetCollection(
            uriTemplate: '/media_object/types',
            order: ['group' => 'ASC', 'value' => 'ASC'],
            parameters: [
                'search' => new QueryParameter(
                    filter: new SearchHierarchicalVocabularyFilter(),
                    property: 'search',
                ),
            ],
        ),
        new Get(
            uriTemplate: '/media_object/types/{id}',
        ),
    ],
    routePrefix: 'vocabulary',
    paginationEnabled: false
)]
class Type
{
    #[ORM\Id,
        ORM\GeneratedValue(strategy: 'SEQUENCE'),
        ORM\Column(type: 'smallint')]
    #[ApiProperty(required: true)]
    public int $id;

    #[ORM\Column(name: 'type_group', type: 'string')]
    public string $group;

    #[ORM\Column(type: 'string')]
    #[ApiProperty(required: true)]
    public string $value;
}
