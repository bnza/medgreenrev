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
use App\Entity\Data\Join\MediaObject\MediaObjectPaleoclimateSamplingSite;
use App\Entity\Vocabulary\MediaObject\Type as MediaObjectType;
use App\Entity\Vocabulary\Region;
use App\Metadata\ExportFeatureCollection;
use App\Metadata\GetFeatureCollection;
use App\Metadata\QueryParameter\ArrayQueryParameter;
use App\Metadata\QueryParameter\BooleanQueryParameter;
use App\Metadata\QueryParameter\DateTimeRangeQueryParameter;
use App\Metadata\QueryParameter\ExactStringQueryParameter;
use App\Metadata\QueryParameter\ExistsQueryParameter;
use App\Metadata\QueryParameter\IntegerRangeQueryParameter;
use App\Metadata\QueryParameter\IriQueryParameter;
use App\Metadata\QueryParameter\PartialStringQueryParameter;
use App\Metadata\QueryParameter\RequestedOrderQueryParameter;
use App\Metadata\QueryParameter\UnaccentedQueryParameter;
use App\Repository\PaleoclimateSamplingSiteRepository;
use App\State\GeoserverFeatureCollectionExtentMatchedProvider;
use App\State\GeoserverFeatureCollectionNumberMatchedProvider;
use App\Validator as AppAssert;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\Mapping\Entity;
use Doctrine\ORM\Mapping\SequenceGenerator;
use Doctrine\ORM\Mapping\Table;
use LongitudeOne\Spatial\PHP\Types\Geography\Point;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[Entity(repositoryClass: PaleoclimateSamplingSiteRepository::class)]
#[Table(name: 'paleoclimate_sampling_sites')]
#[ApiResource(
    operations: [
        new GetCollection(
            uriTemplate: '/data/paleoclimate_sampling_sites',
            formats: ['jsonld' => 'application/ld+json', 'csv' => 'text/csv'],
            parameters: [
                // ------ mediaObject subresource (prefix: `mediaObjects.mediaObject`)
                'exists[mediaObjects.mediaObject.description]' => new ExistsQueryParameter(property: 'mediaObjects.mediaObject.description'),
                'mediaObjects.mediaObject.description' => new UnaccentedQueryParameter(property: 'mediaObjects.mediaObject.description'),
                'mediaObjects.mediaObject.mimeType' => new PartialStringQueryParameter(property: 'mediaObjects.mediaObject.mimeType'),
                'mediaObjects.mediaObject.originalFilename' => new PartialStringQueryParameter(property: 'mediaObjects.mediaObject.originalFilename'),
                'mediaObjects.mediaObject.public' => new BooleanQueryParameter(property: 'mediaObjects.mediaObject.public'),
                'mediaObjects.mediaObject.sha256' => new ExactStringQueryParameter(property: 'mediaObjects.mediaObject.sha256'),
                'mediaObjects.mediaObject.sha256[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.sha256'),
                'mediaObjects.mediaObject.size' => new IntegerRangeQueryParameter(property: 'mediaObjects.mediaObject.size', hydra: false),
                'mediaObjects.mediaObject.size[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.size', itemsSchema: ['type' => 'integer']),
                'mediaObjects.mediaObject.type' => new IriQueryParameter(property: 'mediaObjects.mediaObject.type', targetClass: MediaObjectType::class),
                'mediaObjects.mediaObject.type.group' => new ExactStringQueryParameter(property: 'mediaObjects.mediaObject.type.group'),
                'mediaObjects.mediaObject.type.group[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.type.group'),
                'mediaObjects.mediaObject.type[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.type'),
                'mediaObjects.mediaObject.uploadDate' => new DateTimeRangeQueryParameter(property: 'mediaObjects.mediaObject.uploadDate'),
                'mediaObjects.mediaObject.uploadDate[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.uploadDate'),
                'mediaObjects.mediaObject.uploadedBy.email' => new PartialStringQueryParameter(property: 'mediaObjects.mediaObject.uploadedBy.email'),
                // ------
                'code' => new ExactStringQueryParameter(property: 'code'),
                'code[]' => new ArrayQueryParameter(property: 'code'),
                'description' => new UnaccentedQueryParameter(property: 'description'),
                'exists[description]' => new ExistsQueryParameter(property: 'description'),
                'exists[mediaObjects]' => new ExistsQueryParameter(property: 'mediaObjects'),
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
        new Get(
            uriTemplate: '/data/paleoclimate_sampling_sites/{id}',
        ),
        new Get(
            uriTemplate: '/features/number_matched/paleoclimate_sampling_sites',
            defaults: ['typeName' => 'mgr:paleoclimate_sampling_sites'],
            normalizationContext: ['groups' => ['wfs_number_matched:read']],
            output: WfsGetFeatureCollectionNumberMatched::class,
            provider: GeoserverFeatureCollectionNumberMatchedProvider::class,
            parameters: [
                // ------ mediaObject subresource (prefix: `mediaObjects.mediaObject`)
                'exists[mediaObjects.mediaObject.description]' => new ExistsQueryParameter(property: 'mediaObjects.mediaObject.description', hydra: false),
                'mediaObjects.mediaObject.description' => new UnaccentedQueryParameter(property: 'mediaObjects.mediaObject.description', hydra: false),
                'mediaObjects.mediaObject.mimeType' => new PartialStringQueryParameter(property: 'mediaObjects.mediaObject.mimeType', hydra: false),
                'mediaObjects.mediaObject.originalFilename' => new PartialStringQueryParameter(property: 'mediaObjects.mediaObject.originalFilename', hydra: false),
                'mediaObjects.mediaObject.public' => new BooleanQueryParameter(property: 'mediaObjects.mediaObject.public', hydra: false),
                'mediaObjects.mediaObject.sha256' => new ExactStringQueryParameter(property: 'mediaObjects.mediaObject.sha256', hydra: false),
                'mediaObjects.mediaObject.sha256[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.sha256'),
                'mediaObjects.mediaObject.size' => new IntegerRangeQueryParameter(property: 'mediaObjects.mediaObject.size', hydra: false),
                'mediaObjects.mediaObject.size[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.size', itemsSchema: ['type' => 'integer']),
                'mediaObjects.mediaObject.type' => new IriQueryParameter(property: 'mediaObjects.mediaObject.type', targetClass: MediaObjectType::class, hydra: false),
                'mediaObjects.mediaObject.type.group' => new ExactStringQueryParameter(property: 'mediaObjects.mediaObject.type.group', hydra: false),
                'mediaObjects.mediaObject.type.group[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.type.group'),
                'mediaObjects.mediaObject.type[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.type'),
                'mediaObjects.mediaObject.uploadDate' => new DateTimeRangeQueryParameter(property: 'mediaObjects.mediaObject.uploadDate', hydra: false),
                'mediaObjects.mediaObject.uploadDate[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.uploadDate'),
                'mediaObjects.mediaObject.uploadedBy.email' => new PartialStringQueryParameter(property: 'mediaObjects.mediaObject.uploadedBy.email', hydra: false),
                // ------
                'code' => new ExactStringQueryParameter(property: 'code', hydra: false),
                'code[]' => new ArrayQueryParameter(property: 'code'),
                'description' => new UnaccentedQueryParameter(property: 'description', hydra: false),
                'exists[description]' => new ExistsQueryParameter(property: 'description', hydra: false),
                'exists[mediaObjects]' => new ExistsQueryParameter(property: 'mediaObjects', hydra: false),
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
            uriTemplate: '/features/extent_matched/paleoclimate_sampling_sites',
            defaults: ['typeName' => 'mgr:paleoclimate_sampling_sites'],
            normalizationContext: ['groups' => ['wfs_extent_matched:read']],
            output: WfsGetFeatureCollectionExtentMatched::class,
            provider: GeoserverFeatureCollectionExtentMatchedProvider::class,
            parameters: [
                // ------ mediaObject subresource (prefix: `mediaObjects.mediaObject`)
                'exists[mediaObjects.mediaObject.description]' => new ExistsQueryParameter(property: 'mediaObjects.mediaObject.description', hydra: false),
                'mediaObjects.mediaObject.description' => new UnaccentedQueryParameter(property: 'mediaObjects.mediaObject.description', hydra: false),
                'mediaObjects.mediaObject.mimeType' => new PartialStringQueryParameter(property: 'mediaObjects.mediaObject.mimeType', hydra: false),
                'mediaObjects.mediaObject.originalFilename' => new PartialStringQueryParameter(property: 'mediaObjects.mediaObject.originalFilename', hydra: false),
                'mediaObjects.mediaObject.public' => new BooleanQueryParameter(property: 'mediaObjects.mediaObject.public', hydra: false),
                'mediaObjects.mediaObject.sha256' => new ExactStringQueryParameter(property: 'mediaObjects.mediaObject.sha256', hydra: false),
                'mediaObjects.mediaObject.sha256[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.sha256'),
                'mediaObjects.mediaObject.size' => new IntegerRangeQueryParameter(property: 'mediaObjects.mediaObject.size', hydra: false),
                'mediaObjects.mediaObject.size[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.size', itemsSchema: ['type' => 'integer']),
                'mediaObjects.mediaObject.type' => new IriQueryParameter(property: 'mediaObjects.mediaObject.type', targetClass: MediaObjectType::class, hydra: false),
                'mediaObjects.mediaObject.type.group' => new ExactStringQueryParameter(property: 'mediaObjects.mediaObject.type.group', hydra: false),
                'mediaObjects.mediaObject.type.group[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.type.group'),
                'mediaObjects.mediaObject.type[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.type'),
                'mediaObjects.mediaObject.uploadDate' => new DateTimeRangeQueryParameter(property: 'mediaObjects.mediaObject.uploadDate', hydra: false),
                'mediaObjects.mediaObject.uploadDate[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.uploadDate'),
                'mediaObjects.mediaObject.uploadedBy.email' => new PartialStringQueryParameter(property: 'mediaObjects.mediaObject.uploadedBy.email', hydra: false),
                // ------
                'code' => new ExactStringQueryParameter(property: 'code', hydra: false),
                'code[]' => new ArrayQueryParameter(property: 'code'),
                'description' => new UnaccentedQueryParameter(property: 'description', hydra: false),
                'exists[description]' => new ExistsQueryParameter(property: 'description', hydra: false),
                'exists[mediaObjects]' => new ExistsQueryParameter(property: 'mediaObjects', hydra: false),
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
        new GetFeatureCollection(
            uriTemplate: '/features/paleoclimate_sampling_sites.{_format}',
            typeName: 'mgr:paleoclimate_sampling_sites',
            propertyNames: ['id', 'code', 'name'],
            parameters: [
                // ------ mediaObject subresource (prefix: `mediaObjects.mediaObject`)
                'exists[mediaObjects.mediaObject.description]' => new ExistsQueryParameter(property: 'mediaObjects.mediaObject.description', hydra: false),
                'mediaObjects.mediaObject.description' => new UnaccentedQueryParameter(property: 'mediaObjects.mediaObject.description', hydra: false),
                'mediaObjects.mediaObject.mimeType' => new PartialStringQueryParameter(property: 'mediaObjects.mediaObject.mimeType', hydra: false),
                'mediaObjects.mediaObject.originalFilename' => new PartialStringQueryParameter(property: 'mediaObjects.mediaObject.originalFilename', hydra: false),
                'mediaObjects.mediaObject.public' => new BooleanQueryParameter(property: 'mediaObjects.mediaObject.public', hydra: false),
                'mediaObjects.mediaObject.sha256' => new ExactStringQueryParameter(property: 'mediaObjects.mediaObject.sha256', hydra: false),
                'mediaObjects.mediaObject.sha256[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.sha256'),
                'mediaObjects.mediaObject.size' => new IntegerRangeQueryParameter(property: 'mediaObjects.mediaObject.size', hydra: false),
                'mediaObjects.mediaObject.size[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.size', itemsSchema: ['type' => 'integer']),
                'mediaObjects.mediaObject.type' => new IriQueryParameter(property: 'mediaObjects.mediaObject.type', targetClass: MediaObjectType::class, hydra: false),
                'mediaObjects.mediaObject.type.group' => new ExactStringQueryParameter(property: 'mediaObjects.mediaObject.type.group', hydra: false),
                'mediaObjects.mediaObject.type.group[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.type.group'),
                'mediaObjects.mediaObject.type[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.type'),
                'mediaObjects.mediaObject.uploadDate' => new DateTimeRangeQueryParameter(property: 'mediaObjects.mediaObject.uploadDate', hydra: false),
                'mediaObjects.mediaObject.uploadDate[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.uploadDate'),
                'mediaObjects.mediaObject.uploadedBy.email' => new PartialStringQueryParameter(property: 'mediaObjects.mediaObject.uploadedBy.email', hydra: false),
                // ------
                'code' => new ExactStringQueryParameter(property: 'code', hydra: false),
                'code[]' => new ArrayQueryParameter(property: 'code'),
                'description' => new UnaccentedQueryParameter(property: 'description', hydra: false),
                'exists[description]' => new ExistsQueryParameter(property: 'description', hydra: false),
                'exists[mediaObjects]' => new ExistsQueryParameter(property: 'mediaObjects', hydra: false),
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
            uriTemplate: '/features/export/paleoclimate_sampling_sites',
            typeName: 'mgr:paleoclimate_sampling_sites',
            parameters: [
                // ------ mediaObject subresource (prefix: `mediaObjects.mediaObject`)
                'exists[mediaObjects.mediaObject.description]' => new ExistsQueryParameter(property: 'mediaObjects.mediaObject.description', hydra: false),
                'mediaObjects.mediaObject.description' => new UnaccentedQueryParameter(property: 'mediaObjects.mediaObject.description', hydra: false),
                'mediaObjects.mediaObject.mimeType' => new PartialStringQueryParameter(property: 'mediaObjects.mediaObject.mimeType', hydra: false),
                'mediaObjects.mediaObject.originalFilename' => new PartialStringQueryParameter(property: 'mediaObjects.mediaObject.originalFilename', hydra: false),
                'mediaObjects.mediaObject.public' => new BooleanQueryParameter(property: 'mediaObjects.mediaObject.public', hydra: false),
                'mediaObjects.mediaObject.sha256' => new ExactStringQueryParameter(property: 'mediaObjects.mediaObject.sha256', hydra: false),
                'mediaObjects.mediaObject.sha256[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.sha256'),
                'mediaObjects.mediaObject.size' => new IntegerRangeQueryParameter(property: 'mediaObjects.mediaObject.size', hydra: false),
                'mediaObjects.mediaObject.size[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.size', itemsSchema: ['type' => 'integer']),
                'mediaObjects.mediaObject.type' => new IriQueryParameter(property: 'mediaObjects.mediaObject.type', targetClass: MediaObjectType::class, hydra: false),
                'mediaObjects.mediaObject.type.group' => new ExactStringQueryParameter(property: 'mediaObjects.mediaObject.type.group', hydra: false),
                'mediaObjects.mediaObject.type.group[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.type.group'),
                'mediaObjects.mediaObject.type[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.type'),
                'mediaObjects.mediaObject.uploadDate' => new DateTimeRangeQueryParameter(property: 'mediaObjects.mediaObject.uploadDate', hydra: false),
                'mediaObjects.mediaObject.uploadDate[]' => new ArrayQueryParameter(property: 'mediaObjects.mediaObject.uploadDate'),
                'mediaObjects.mediaObject.uploadedBy.email' => new PartialStringQueryParameter(property: 'mediaObjects.mediaObject.uploadedBy.email', hydra: false),
                // ------
                'code' => new ExactStringQueryParameter(property: 'code', hydra: false),
                'code[]' => new ArrayQueryParameter(property: 'code'),
                'description' => new UnaccentedQueryParameter(property: 'description', hydra: false),
                'exists[description]' => new ExistsQueryParameter(property: 'description', hydra: false),
                'exists[mediaObjects]' => new ExistsQueryParameter(property: 'mediaObjects', hydra: false),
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
            uriTemplate: '/data/paleoclimate_sampling_sites/{id}',
            security: 'is_granted("delete", object)',
            validationContext: ['groups' => ['validation:paleoclimate_sampling_sites:delete']],
            validate: true
        ),
        new Patch(
            uriTemplate: '/data/paleoclimate_sampling_sites/{id}',
            security: 'is_granted("update", object)',
            validationContext: ['groups' => ['validation:paleoclimate_sampling_sites:create']],
        ),
        new Post(
            uriTemplate: '/data/paleoclimate_sampling_sites',
            securityPostDenormalize: 'is_granted("create", object)',
            validationContext: ['groups' => ['validation:paleoclimate_sampling_sites:create']],
        ),
    ],
    normalizationContext: ['groups' => ['paleoclimate_sampling_sites:acl:read']],
    denormalizationContext: ['groups' => ['paleoclimate_sampling_sites:create']],
    order: ['id' => 'DESC'],
)]
#[UniqueEntity(
    fields: ['code'],
    message: 'Duplicate paleoclimate sampling site code.',
    groups: ['validation:paleoclimate_sampling_sites:create']
)]
#[UniqueEntity(
    fields: ['name'],
    message: 'Duplicate paleoclimate sampling site name.',
    groups: ['validation:paleoclimate_sampling_sites:create']
)]
#[AppAssert\NotReferenced(self::class, message: 'Cannot delete the sampling site because it is referenced by: {{ classes }}.', groups: ['validation:paleoclimate_sampling_sites:delete'])]
class PaleoclimateSamplingSite
{
    #[ORM\Id,
        ORM\GeneratedValue(strategy: 'SEQUENCE'),
        ORM\Column(type: 'bigint', unique: true)]
    #[SequenceGenerator(sequenceName: 'context_id_seq')]
    #[Groups([
        'paleoclimate_sampling_sites:acl:read',
        'paleoclimate_sampling_sites:export',
    ])]
    #[ApiProperty(required: true)]
    private int $id;

    #[ORM\Column(type: 'string', unique: true)]
    #[Groups([
        'sampling_su:acl:read',
        'sediment_core:acl:read',
        'paleoclimate_sampling_sites:acl:read',
        'paleoclimate_sampling_sites:create',
        'paleoclimate_sampling_sites:export',
        'paleoclimate_sample:acl:read',
        'paleoclimate_sample:export',
    ])]
    #[Assert\NotBlank(groups: ['validation:paleoclimate_sampling_sites:create'])]
    private string $code;

    #[ORM\Column(type: 'string', unique: true)]
    #[Groups([
        'sampling_su:acl:read',
        'sediment_core:acl:read',
        'paleoclimate_sampling_sites:acl:read',
        'paleoclimate_sampling_sites:create',
        'paleoclimate_sampling_sites:export',
        'paleoclimate_sample:acl:read',
        'paleoclimate_sample:export',
    ])]
    #[Assert\NotBlank(groups: ['validation:paleoclimate_sampling_sites:create'])]
    private string $name;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Groups([
        'paleoclimate_sampling_sites:acl:read',
        'paleoclimate_sampling_sites:create',
        'paleoclimate_sampling_sites:export',
    ])]
    private ?string $description = null;

    #[ORM\Column(name: 'the_geom', type: 'geography_point', nullable: true, options: ['srid' => 4326])]
    private Point $point;

    #[ORM\ManyToOne(targetEntity: Region::class)]
    #[ORM\JoinColumn(name: 'region_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    #[Groups([
        'paleoclimate_sampling_sites:acl:read',
        'paleoclimate_sampling_sites:create',
        'paleoclimate_sampling_sites:export',
    ])]
    #[ApiProperty(required: true)]
    #[Assert\NotBlank(groups: ['validation:paleoclimate_sampling_sites:create'])]
    private Region $region;

    #[ORM\OneToMany(
        targetEntity: MediaObjectPaleoclimateSamplingSite::class,
        mappedBy: 'item',
        orphanRemoval: true
    )]
    private Collection $mediaObjects;

    #[ORM\OneToMany(targetEntity: PaleoclimateSample::class, mappedBy: 'site')]
    private Collection $samples;

    public function __construct()
    {
        $this->samples = new ArrayCollection();
        $this->mediaObjects = new ArrayCollection();
    }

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
        'paleoclimate_sampling_sites:acl:read',
    ])]
    public function getN(): float
    {
        return $this->point->getLatitude();
    }

    #[Groups([
        'paleoclimate_sampling_sites:create',
    ])]
    public function setN(float $n): self
    {
        $this->point = isset($this->point) ? clone $this->point : new Point(0, 0);
        $this->point->setLatitude($n);

        return $this;
    }

    #[Groups([
        'paleoclimate_sampling_sites:acl:read',
    ])]
    public function getE(): float
    {
        return $this->point->getLongitude();
    }

    #[Groups([
        'paleoclimate_sampling_sites:create',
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
