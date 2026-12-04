<?php

namespace App\Entity\Data\View\List;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use App\Entity\Data\ArchaeologicalSite;
use App\Metadata\QueryParameter\ExactStringQueryParameter;
use App\Metadata\QueryParameter\IriQueryParameter;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(
    name: 'vw_buildings',
)]
#[ApiResource(
    shortName: 'ListBuildings',
    operations: [
        new Get(
            uriTemplate: '/buildings/{id}',
        ),
        new GetCollection(
            uriTemplate: '/buildings',
            parameters: [
                'site' => new IriQueryParameter(property: 'site', targetClass: ArchaeologicalSite::class),
                'area' => new ExactStringQueryParameter(property: 'area'),
                'value' => new ExactStringQueryParameter(property: 'value'),
            ],
        ),
    ],
    routePrefix: 'list',
    order: ['value' => 'ASC'],
)]
class BuildingView
{
    #[ORM\Id,
        ORM\GeneratedValue(strategy: 'IDENTITY'),
        ORM\Column(type: 'string', unique: true)]
    #[ApiProperty(required: true)]
    #[ApiProperty(required: true)]
    public readonly string $id;

    #[ORM\ManyToOne(targetEntity: ArchaeologicalSite::class)]
    #[ORM\JoinColumn(name: 'site_id', nullable: false, onDelete: 'RESTRICT')]
    #[ApiProperty(required: true)]
    public readonly ArchaeologicalSite $site;

    #[ORM\Column(type: 'string')]
    public readonly ?string $area;

    #[ORM\Column(type: 'string')]
    #[ApiProperty(required: true)]
    public readonly string $value;
}
