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
    name: 'vw_analysis_laboratories',
)]
#[ApiResource(
    shortName: 'ListAnalysisLaboratory',
    operations: [
        new Get(
            uriTemplate: '/analyses/laboratories/{id}',
        ),
        new GetCollection(
            uriTemplate: '/analyses/laboratories',
            parameters: [
                'value' => new PartialStringQueryParameter(property: 'value'),
            ],
        ),
    ],
    routePrefix: 'list',
    order: ['value' => 'ASC'],
)]
class AnalysisLaboratoryView
{
    #[ORM\Id,
        ORM\GeneratedValue(strategy: 'IDENTITY'),
        ORM\Column(type: 'string', unique: true)]
    #[ApiProperty(required: true)]
    public readonly string $id;

    #[ORM\Column(type: 'string')]
    public readonly string $value;
}
