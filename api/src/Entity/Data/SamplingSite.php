<?php

declare(strict_types=1);

namespace App\Entity\Data;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\QueryParameter;
use App\Doctrine\Filter\SearchSiteFilter;
use App\Dto\Output\WfsGetFeatureCollectionExtentMatched;
use App\Dto\Output\WfsGetFeatureCollectionNumberMatched;
use App\Entity\Vocabulary\Region;
use App\Metadata\ExportFeatureCollection;
use App\Metadata\GetFeatureCollection;
use App\Metadata\QueryParameter\ArrayQueryParameter;
use App\Metadata\QueryParameter\ExactStringQueryParameter;
use App\Metadata\QueryParameter\ExistsQueryParameter;
use App\Metadata\QueryParameter\IriQueryParameter;
use App\Metadata\QueryParameter\RequestedOrderQueryParameter;
use App\Metadata\QueryParameter\UnaccentedQueryParameter;
use App\Repository\SamplingSiteRepository;
use App\State\GeoserverFeatureCollectionExtentMatchedProvider;
use App\State\GeoserverFeatureCollectionNumberMatchedProvider;
use App\Validator as AppAssert;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\Mapping\Entity;
use Doctrine\ORM\Mapping\SequenceGenerator;
use Doctrine\ORM\Mapping\Table;
use LongitudeOne\Spatial\PHP\Types\Geography\Point;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[Entity(repositoryClass: SamplingSiteRepository::class)]
#[Table(name: 'sampling_sites')]
#[ApiResource(
    operations: [
        new Get(
            uriTemplate: '/data/sampling_sites/{id}',
        ),
        new Get(
            uriTemplate: '/features/number_matched/sampling_sites',
            defaults: ['typeName' => 'mgr:sampling_sites'],
            normalizationContext: ['groups' => ['wfs_number_matched:read']],
            output: WfsGetFeatureCollectionNumberMatched::class,
            provider: GeoserverFeatureCollectionNumberMatchedProvider::class,
            parameters: [
                'code' => new ExactStringQueryParameter(property: 'code', hydra: false),
                'code[]' => new ArrayQueryParameter(property: 'code'),
                'description' => new UnaccentedQueryParameter(property: 'description', hydra: false),
                'exists[description]' => new ExistsQueryParameter(property: 'description', hydra: false),
                'name' => new UnaccentedQueryParameter(property: 'name', hydra: false),
                'order[code]' => new RequestedOrderQueryParameter(property: 'code'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[name]' => new RequestedOrderQueryParameter(property: 'name'),
                'order[region.value]' => new RequestedOrderQueryParameter(property: 'region.value'),
                'region' => new IriQueryParameter(property: 'region', targetClass: Region::class, hydra: false),
                'region[]' => new ArrayQueryParameter(property: 'region'),
                'region.value' => new UnaccentedQueryParameter(property: 'region.value', hydra: false),
                'search' => new QueryParameter(
                    filter: SearchSiteFilter::class,
                    property: 'search',
                    hydra: false,
                ),
            ],
        ),
        new Get(
            uriTemplate: '/features/extent_matched/sampling_sites',
            defaults: ['typeName' => 'mgr:sampling_sites'],
            normalizationContext: ['groups' => ['wfs_extent_matched:read']],
            output: WfsGetFeatureCollectionExtentMatched::class,
            provider: GeoserverFeatureCollectionExtentMatchedProvider::class,
            parameters: [
                'code' => new ExactStringQueryParameter(property: 'code', hydra: false),
                'code[]' => new ArrayQueryParameter(property: 'code'),
                'description' => new UnaccentedQueryParameter(property: 'description', hydra: false),
                'exists[description]' => new ExistsQueryParameter(property: 'description', hydra: false),
                'name' => new UnaccentedQueryParameter(property: 'name', hydra: false),
                'order[code]' => new RequestedOrderQueryParameter(property: 'code'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[name]' => new RequestedOrderQueryParameter(property: 'name'),
                'order[region.value]' => new RequestedOrderQueryParameter(property: 'region.value'),
                'region' => new IriQueryParameter(property: 'region', targetClass: Region::class, hydra: false),
                'region[]' => new ArrayQueryParameter(property: 'region'),
                'region.value' => new UnaccentedQueryParameter(property: 'region.value', hydra: false),
                'search' => new QueryParameter(
                    filter: SearchSiteFilter::class,
                    property: 'search',
                    hydra: false,
                ),
            ],
        ),
        new GetCollection(
            uriTemplate: '/data/sampling_sites',
            formats: ['jsonld' => 'application/ld+json', 'csv' => 'text/csv'],
            parameters: [
                'code' => new ExactStringQueryParameter(property: 'code'),
                'code[]' => new ArrayQueryParameter(property: 'code'),
                'description' => new UnaccentedQueryParameter(property: 'description'),
                'exists[description]' => new ExistsQueryParameter(property: 'description'),
                'name' => new UnaccentedQueryParameter(property: 'name'),
                'order[code]' => new RequestedOrderQueryParameter(property: 'code'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[name]' => new RequestedOrderQueryParameter(property: 'name'),
                'order[region.value]' => new RequestedOrderQueryParameter(property: 'region.value'),
                'region' => new IriQueryParameter(property: 'region', targetClass: Region::class),
                'region[]' => new ArrayQueryParameter(property: 'region'),
                'region.value' => new UnaccentedQueryParameter(property: 'region.value'),
                'search' => new QueryParameter(
                    filter: SearchSiteFilter::class,
                    property: 'search',
                ),
            ],
        ),
        new GetFeatureCollection(
            uriTemplate: '/features/sampling_sites.{_format}',
            typeName: 'mgr:sampling_sites',
            propertyNames: ['id', 'code', 'name'],
            parameters: [
                'code' => new ExactStringQueryParameter(property: 'code', hydra: false),
                'code[]' => new ArrayQueryParameter(property: 'code'),
                'description' => new UnaccentedQueryParameter(property: 'description', hydra: false),
                'exists[description]' => new ExistsQueryParameter(property: 'description', hydra: false),
                'name' => new UnaccentedQueryParameter(property: 'name', hydra: false),
                'order[code]' => new RequestedOrderQueryParameter(property: 'code'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[name]' => new RequestedOrderQueryParameter(property: 'name'),
                'order[region.value]' => new RequestedOrderQueryParameter(property: 'region.value'),
                'region' => new IriQueryParameter(property: 'region', targetClass: Region::class, hydra: false),
                'region[]' => new ArrayQueryParameter(property: 'region'),
                'region.value' => new UnaccentedQueryParameter(property: 'region.value', hydra: false),
                'search' => new QueryParameter(
                    filter: SearchSiteFilter::class,
                    property: 'search',
                    hydra: false,
                ),
            ],
        ),
        new ExportFeatureCollection(
            uriTemplate: '/features/export/sampling_sites',
            typeName: 'mgr:sampling_sites',
            parameters: [
                'code' => new ExactStringQueryParameter(property: 'code', hydra: false),
                'code[]' => new ArrayQueryParameter(property: 'code'),
                'description' => new UnaccentedQueryParameter(property: 'description', hydra: false),
                'exists[description]' => new ExistsQueryParameter(property: 'description', hydra: false),
                'name' => new UnaccentedQueryParameter(property: 'name', hydra: false),
                'order[code]' => new RequestedOrderQueryParameter(property: 'code'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[name]' => new RequestedOrderQueryParameter(property: 'name'),
                'order[region.value]' => new RequestedOrderQueryParameter(property: 'region.value'),
                'region' => new IriQueryParameter(property: 'region', targetClass: Region::class, hydra: false),
                'region[]' => new ArrayQueryParameter(property: 'region'),
                'region.value' => new UnaccentedQueryParameter(property: 'region.value', hydra: false),
                'search' => new QueryParameter(
                    filter: SearchSiteFilter::class,
                    property: 'search',
                    hydra: false,
                ),
            ],
        ),
        new Delete(
            uriTemplate: '/data/sampling_sites/{id}',
            security: 'is_granted("delete", object)',
            validationContext: ['groups' => ['validation:sampling_site:delete']],
            validate: true
        ),
        new Patch(
            uriTemplate: '/data/sampling_sites/{id}',
            security: 'is_granted("update", object)',
            validationContext: ['groups' => ['validation:sampling_site:create']],
        ),
        new Post(
            uriTemplate: '/data/sampling_sites',
            securityPostDenormalize: 'is_granted("create", object)',
            validationContext: ['groups' => ['validation:sampling_site:create']],
        ),
    ],
    normalizationContext: ['groups' => ['sampling_site:acl:read']],
    denormalizationContext: ['groups' => ['sampling_site:create']],
    order: ['id' => 'DESC'],
)]
#[UniqueEntity(
    fields: ['code'],
    message: 'Duplicate sampling site code.',
    groups: ['validation:sampling_site:create']
)]
#[UniqueEntity(
    fields: ['name'],
    message: 'Duplicate sampling site name.',
    groups: ['validation:sampling_site:create']
)]
#[AppAssert\NotReferenced(self::class, message: 'Cannot delete the sampling site because it is referenced by: {{ classes }}.', groups: ['validation:sampling_site:delete'])]
class SamplingSite
{
    #[ORM\Id,
        ORM\GeneratedValue(strategy: 'SEQUENCE'),
        ORM\Column(type: 'bigint', unique: true)]
    #[SequenceGenerator(sequenceName: 'context_id_seq')]
    #[Groups([
        'sampling_site:acl:read',
        'sampling_site:export',
    ])]
    #[ApiProperty(required: true)]
    private int $id;

    #[ORM\Column(type: 'string', unique: true)]
    #[Groups([
        'sampling_su:acl:read',
        'sediment_core:acl:read',
        'sampling_site:acl:read',
        'sampling_site:create',
        'sampling_site:export',
        'sampling_su:export',
        'sediment_core_depth:acl:read',
        'sediment_core_depth:stratigraphic_units:acl:read',
    ])]
    #[Assert\NotBlank(groups: ['validation:sampling_site:create'])]
    private string $code;

    #[ORM\Column(type: 'string', unique: true)]
    #[Groups([
        'sampling_su:acl:read',
        'sediment_core:acl:read',
        'sampling_site:acl:read',
        'sampling_site:create',
        'sampling_site:export',
        'sampling_su:export',
        'sediment_core_depth:acl:read',
        'sediment_core_depth:stratigraphic_units:acl:read',
    ])]
    #[Assert\NotBlank(groups: ['validation:sampling_site:create'])]
    private string $name;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Groups([
        'sampling_site:acl:read',
        'sampling_site:create',
        'sampling_site:export',
    ])]
    private ?string $description = null;

    #[ORM\Column(name: 'the_geom', type: 'geography_point', nullable: true, options: ['srid' => 4326])]
    private Point $point;

    #[ORM\ManyToOne(targetEntity: Region::class)]
    #[ORM\JoinColumn(name: 'region_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    #[Groups([
        'sampling_site:acl:read',
        'sampling_site:create',
        'sampling_site:export',
    ])]
    private Region $region;

    public function getId(): int
    {
        return $this->id;
    }

    public function setId(int $id): self
    {
        $this->id = $id;

        return $this;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function setCode(string $code): self
    {
        $this->code = strtoupper($code);

        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = $name;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): self
    {
        $this->description = $description;

        return $this;
    }

    public function getPoint(): Point
    {
        return $this->point;
    }

    public function setPoint(Point $point): self
    {
        $this->point = $point;

        return $this;
    }

    #[Groups([
        'sampling_site:acl:read',
    ])]
    public function getN(): float
    {
        return $this->point->getLatitude();
    }

    #[Groups([
        'sampling_site:create',
    ])]
    public function setN(float $n): self
    {
        $this->point = isset($this->point) ? clone $this->point : new Point(0, 0);
        $this->point->setLatitude($n);

        return $this;
    }

    #[Groups([
        'sampling_site:acl:read',
    ])]
    public function getE(): float
    {
        return $this->point->getLongitude();
    }

    #[Groups([
        'sampling_site:create',
    ])]
    public function setE(float $e): self
    {
        $this->point = isset($this->point) ? clone $this->point : new Point(0, 0);
        $this->point->setLongitude($e);

        return $this;
    }

    public function getRegion(): Region
    {
        return $this->region;
    }

    public function setRegion(Region $region): self
    {
        $this->region = $region;

        return $this;
    }
}
