<?php

namespace App\Entity\Data\View\List;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use App\Metadata\QueryParameter\PartialStringQueryParameter;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(
    name: 'vw_history_animal_terms',
)]
#[ApiResource(
    shortName: 'ListHistoryAnimalTerm',
    operations: [
        new Get(
            uriTemplate: '/history/animal-terms/{id}',
        ),
        new GetCollection(
            uriTemplate: '/history/animal-terms',
            parameters: [
                'value' => new PartialStringQueryParameter(property: 'value'),
            ],
        ),
    ],
    routePrefix: 'list',
    order: ['value' => 'ASC'],
)]
class HistoryAnimalTermView
{
    #[ORM\Id,
        ORM\GeneratedValue(strategy: 'IDENTITY'),
        ORM\Column(type: 'string', unique: true)]
    #[ApiProperty(required: true)]
    public readonly string $id;

    #[ORM\Column(type: 'string')]
    public readonly string $value;
}
