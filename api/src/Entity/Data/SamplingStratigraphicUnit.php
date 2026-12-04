<?php

namespace App\Entity\Data;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Link;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\QueryParameter;
use App\Dto\Output\WfsGetFeatureCollectionExtentMatched;
use App\Dto\Output\WfsGetFeatureCollectionNumberMatched;
use App\Entity\Data\Join\MediaObject\MediaObjectSamplingStratigraphicUnit;
use App\Entity\Data\Join\SedimentCoreDepth;
use App\Entity\Data\View\Code\SamplingStratigraphicUnitCodeView;
use App\Metadata\ExportFeatureCollection;
use App\Metadata\GetAggregatedFeatureCollection;
use App\Metadata\QueryParameter\ArrayQueryParameter;
use App\Metadata\QueryParameter\ExistsQueryParameter;
use App\Metadata\QueryParameter\IntegerRangeQueryParameter;
use App\Metadata\QueryParameter\IriQueryParameter;
use App\Metadata\QueryParameter\RequestedOrderQueryParameter;
use App\Metadata\QueryParameter\UnaccentedQueryParameter;
use App\Repository\SamplingStratigraphicUnitRepository;
use App\State\GeoserverAggregatedExtentMatchedProvider;
use App\State\GeoserverAggregatedNumberMatchedProvider;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\Mapping\Entity;
use Doctrine\ORM\Mapping\SequenceGenerator;
use Doctrine\ORM\Mapping\Table;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[Entity(repositoryClass: SamplingStratigraphicUnitRepository::class)]
#[Table(name: 'sampling_sus')]
#[ORM\UniqueConstraint(columns: ['site_id', 'number'])]
#[ApiResource(
    operations: [
        new Get(
            uriTemplate: '/data/sampling_stratigraphic_units/{id}',
        ),
        new GetCollection(
            uriTemplate: '/data/sampling_stratigraphic_units',
            formats: ['jsonld' => 'application/ld+json', 'csv' => 'text/csv'],
            parameters: [
                'chronologyLower' => new IntegerRangeQueryParameter(property: 'chronologyLower'),
                'chronologyLower[]' => new ArrayQueryParameter(property: 'chronologyLower', itemsSchema: ['type' => 'integer']),
                'chronologyUpper' => new IntegerRangeQueryParameter(property: 'chronologyUpper'),
                'chronologyUpper[]' => new ArrayQueryParameter(property: 'chronologyUpper', itemsSchema: ['type' => 'integer']),
                'description' => new UnaccentedQueryParameter(property: 'description'),
                'exists[chronologyLower]' => new ExistsQueryParameter(property: 'chronologyLower'),
                'exists[chronologyUpper]' => new ExistsQueryParameter(property: 'chronologyUpper'),
                'exists[description]' => new ExistsQueryParameter(property: 'description'),
                'exists[mediaObjects]' => new ExistsQueryParameter(property: 'mediaObjects'),
                'interpretation' => new UnaccentedQueryParameter(property: 'interpretation'),
                'number' => new IntegerRangeQueryParameter(property: 'number'),
                'number[]' => new ArrayQueryParameter(property: 'number', itemsSchema: ['type' => 'integer']),
                'order[chronologyLower]' => new RequestedOrderQueryParameter(property: 'chronologyLower'),
                'order[chronologyUpper]' => new RequestedOrderQueryParameter(property: 'chronologyUpper'),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[number]' => new RequestedOrderQueryParameter(property: 'number'),
                'order[site.code]' => new RequestedOrderQueryParameter(property: 'site.code'),
                'search' => new QueryParameter(
                    filter: 'app.filter.sampling_su_code_search',
                    property: 'codeView.code',
                ),
                'site' => new IriQueryParameter(property: 'site', targetClass: SamplingSite::class),
                'site[]' => new ArrayQueryParameter(property: 'site'),
            ],
        ),
        new GetCollection(
            uriTemplate: '/data/sampling_sites/{parentId}/stratigraphic_units',
            formats: ['jsonld' => 'application/ld+json', 'csv' => 'text/csv'],
            uriVariables: [
                'parentId' => new Link(
                    toProperty: 'site',
                    fromClass: SamplingSite::class,
                ),
            ],
            parameters: [
                'chronologyLower' => new IntegerRangeQueryParameter(property: 'chronologyLower'),
                'chronologyLower[]' => new ArrayQueryParameter(property: 'chronologyLower', itemsSchema: ['type' => 'integer']),
                'chronologyUpper' => new IntegerRangeQueryParameter(property: 'chronologyUpper'),
                'chronologyUpper[]' => new ArrayQueryParameter(property: 'chronologyUpper', itemsSchema: ['type' => 'integer']),
                'description' => new UnaccentedQueryParameter(property: 'description'),
                'exists[chronologyLower]' => new ExistsQueryParameter(property: 'chronologyLower'),
                'exists[chronologyUpper]' => new ExistsQueryParameter(property: 'chronologyUpper'),
                'exists[description]' => new ExistsQueryParameter(property: 'description'),
                'exists[mediaObjects]' => new ExistsQueryParameter(property: 'mediaObjects'),
                'interpretation' => new UnaccentedQueryParameter(property: 'interpretation'),
                'number' => new IntegerRangeQueryParameter(property: 'number'),
                'number[]' => new ArrayQueryParameter(property: 'number', itemsSchema: ['type' => 'integer']),
                'order[chronologyLower]' => new RequestedOrderQueryParameter(property: 'chronologyLower'),
                'order[chronologyUpper]' => new RequestedOrderQueryParameter(property: 'chronologyUpper'),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[number]' => new RequestedOrderQueryParameter(property: 'number'),
                'order[site.code]' => new RequestedOrderQueryParameter(property: 'site.code'),
                'search' => new QueryParameter(
                    filter: 'app.filter.sampling_su_code_search',
                    property: 'codeView.code',
                ),
                'site' => new IriQueryParameter(property: 'site', targetClass: SamplingSite::class),
                'site[]' => new ArrayQueryParameter(property: 'site'),
            ],
        ),
        new Delete(
            uriTemplate: '/data/sampling_stratigraphic_units/{id}',
            security: 'is_granted("delete", object)',
        ),
        new Patch(
            uriTemplate: '/data/sampling_stratigraphic_units/{id}',
            security: 'is_granted("update", object)',
        ),
        new Post(
            uriTemplate: '/data/sampling_stratigraphic_units',
            securityPostDenormalize: 'is_granted("create", object)',
        ),
        new GetAggregatedFeatureCollection(
            uriTemplate: '/features/sampling_stratigraphic_units.{_format}',
            typeName: 'mgr:sampling_sites',
            parentAccessor: 'site',
            entityTypeName: 'mgr:sampling_stratigraphic_units',
            parameters: [
                'chronologyLower' => new IntegerRangeQueryParameter(property: 'chronologyLower', hydra: false),
                'chronologyLower[]' => new ArrayQueryParameter(property: 'chronologyLower', itemsSchema: ['type' => 'integer']),
                'chronologyUpper' => new IntegerRangeQueryParameter(property: 'chronologyUpper', hydra: false),
                'chronologyUpper[]' => new ArrayQueryParameter(property: 'chronologyUpper', itemsSchema: ['type' => 'integer']),
                'description' => new UnaccentedQueryParameter(property: 'description', hydra: false),
                'exists[chronologyLower]' => new ExistsQueryParameter(property: 'chronologyLower', hydra: false),
                'exists[chronologyUpper]' => new ExistsQueryParameter(property: 'chronologyUpper', hydra: false),
                'exists[description]' => new ExistsQueryParameter(property: 'description', hydra: false),
                'exists[mediaObjects]' => new ExistsQueryParameter(property: 'mediaObjects', hydra: false),
                'interpretation' => new UnaccentedQueryParameter(property: 'interpretation', hydra: false),
                'number' => new IntegerRangeQueryParameter(property: 'number', hydra: false),
                'number[]' => new ArrayQueryParameter(property: 'number', itemsSchema: ['type' => 'integer']),
                'order[chronologyLower]' => new RequestedOrderQueryParameter(property: 'chronologyLower'),
                'order[chronologyUpper]' => new RequestedOrderQueryParameter(property: 'chronologyUpper'),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[number]' => new RequestedOrderQueryParameter(property: 'number'),
                'order[site.code]' => new RequestedOrderQueryParameter(property: 'site.code'),
                'search' => new QueryParameter(
                    filter: 'app.filter.sampling_su_code_search',
                    property: 'codeView.code',
                    hydra: false,
                ),
                'site' => new IriQueryParameter(property: 'site', targetClass: SamplingSite::class, hydra: false),
                'site[]' => new ArrayQueryParameter(property: 'site'),
            ],
        ),
        new Get(
            uriTemplate: '/features/number_matched/sampling_stratigraphic_units',
            defaults: ['typeName' => 'mgr:sampling_sites', 'parentAccessor' => 'site'],
            normalizationContext: ['groups' => ['wfs_number_matched:read']],
            output: WfsGetFeatureCollectionNumberMatched::class,
            provider: GeoserverAggregatedNumberMatchedProvider::class,
            parameters: [
                'chronologyLower' => new IntegerRangeQueryParameter(property: 'chronologyLower', hydra: false),
                'chronologyLower[]' => new ArrayQueryParameter(property: 'chronologyLower', itemsSchema: ['type' => 'integer']),
                'chronologyUpper' => new IntegerRangeQueryParameter(property: 'chronologyUpper', hydra: false),
                'chronologyUpper[]' => new ArrayQueryParameter(property: 'chronologyUpper', itemsSchema: ['type' => 'integer']),
                'description' => new UnaccentedQueryParameter(property: 'description', hydra: false),
                'exists[chronologyLower]' => new ExistsQueryParameter(property: 'chronologyLower', hydra: false),
                'exists[chronologyUpper]' => new ExistsQueryParameter(property: 'chronologyUpper', hydra: false),
                'exists[description]' => new ExistsQueryParameter(property: 'description', hydra: false),
                'exists[mediaObjects]' => new ExistsQueryParameter(property: 'mediaObjects', hydra: false),
                'interpretation' => new UnaccentedQueryParameter(property: 'interpretation', hydra: false),
                'number' => new IntegerRangeQueryParameter(property: 'number', hydra: false),
                'number[]' => new ArrayQueryParameter(property: 'number', itemsSchema: ['type' => 'integer']),
                'order[chronologyLower]' => new RequestedOrderQueryParameter(property: 'chronologyLower'),
                'order[chronologyUpper]' => new RequestedOrderQueryParameter(property: 'chronologyUpper'),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[number]' => new RequestedOrderQueryParameter(property: 'number'),
                'order[site.code]' => new RequestedOrderQueryParameter(property: 'site.code'),
                'search' => new QueryParameter(
                    filter: 'app.filter.sampling_su_code_search',
                    property: 'codeView.code',
                    hydra: false,
                ),
                'site' => new IriQueryParameter(property: 'site', targetClass: SamplingSite::class, hydra: false),
                'site[]' => new ArrayQueryParameter(property: 'site'),
            ],
        ),
        new Get(
            uriTemplate: '/features/extent_matched/sampling_stratigraphic_units',
            defaults: ['typeName' => 'mgr:sampling_sites', 'parentAccessor' => 'site'],
            normalizationContext: ['groups' => ['wfs_extent_matched:read']],
            output: WfsGetFeatureCollectionExtentMatched::class,
            provider: GeoserverAggregatedExtentMatchedProvider::class,
            parameters: [
                'chronologyLower' => new IntegerRangeQueryParameter(property: 'chronologyLower', hydra: false),
                'chronologyLower[]' => new ArrayQueryParameter(property: 'chronologyLower', itemsSchema: ['type' => 'integer']),
                'chronologyUpper' => new IntegerRangeQueryParameter(property: 'chronologyUpper', hydra: false),
                'chronologyUpper[]' => new ArrayQueryParameter(property: 'chronologyUpper', itemsSchema: ['type' => 'integer']),
                'description' => new UnaccentedQueryParameter(property: 'description', hydra: false),
                'exists[chronologyLower]' => new ExistsQueryParameter(property: 'chronologyLower', hydra: false),
                'exists[chronologyUpper]' => new ExistsQueryParameter(property: 'chronologyUpper', hydra: false),
                'exists[description]' => new ExistsQueryParameter(property: 'description', hydra: false),
                'exists[mediaObjects]' => new ExistsQueryParameter(property: 'mediaObjects', hydra: false),
                'interpretation' => new UnaccentedQueryParameter(property: 'interpretation', hydra: false),
                'number' => new IntegerRangeQueryParameter(property: 'number', hydra: false),
                'number[]' => new ArrayQueryParameter(property: 'number', itemsSchema: ['type' => 'integer']),
                'order[chronologyLower]' => new RequestedOrderQueryParameter(property: 'chronologyLower'),
                'order[chronologyUpper]' => new RequestedOrderQueryParameter(property: 'chronologyUpper'),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[number]' => new RequestedOrderQueryParameter(property: 'number'),
                'order[site.code]' => new RequestedOrderQueryParameter(property: 'site.code'),
                'search' => new QueryParameter(
                    filter: 'app.filter.sampling_su_code_search',
                    property: 'codeView.code',
                    hydra: false,
                ),
                'site' => new IriQueryParameter(property: 'site', targetClass: SamplingSite::class, hydra: false),
                'site[]' => new ArrayQueryParameter(property: 'site'),
            ],
        ),
        new ExportFeatureCollection(
            uriTemplate: '/features/export/sampling_stratigraphic_units',
            typeName: 'mgr:sampling_stratigraphic_units',
            parameters: [
                'chronologyLower' => new IntegerRangeQueryParameter(property: 'chronologyLower', hydra: false),
                'chronologyLower[]' => new ArrayQueryParameter(property: 'chronologyLower', itemsSchema: ['type' => 'integer']),
                'chronologyUpper' => new IntegerRangeQueryParameter(property: 'chronologyUpper', hydra: false),
                'chronologyUpper[]' => new ArrayQueryParameter(property: 'chronologyUpper', itemsSchema: ['type' => 'integer']),
                'description' => new UnaccentedQueryParameter(property: 'description', hydra: false),
                'exists[chronologyLower]' => new ExistsQueryParameter(property: 'chronologyLower', hydra: false),
                'exists[chronologyUpper]' => new ExistsQueryParameter(property: 'chronologyUpper', hydra: false),
                'exists[description]' => new ExistsQueryParameter(property: 'description', hydra: false),
                'exists[mediaObjects]' => new ExistsQueryParameter(property: 'mediaObjects', hydra: false),
                'interpretation' => new UnaccentedQueryParameter(property: 'interpretation', hydra: false),
                'number' => new IntegerRangeQueryParameter(property: 'number', hydra: false),
                'number[]' => new ArrayQueryParameter(property: 'number', itemsSchema: ['type' => 'integer']),
                'order[chronologyLower]' => new RequestedOrderQueryParameter(property: 'chronologyLower'),
                'order[chronologyUpper]' => new RequestedOrderQueryParameter(property: 'chronologyUpper'),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[number]' => new RequestedOrderQueryParameter(property: 'number'),
                'order[site.code]' => new RequestedOrderQueryParameter(property: 'site.code'),
                'search' => new QueryParameter(
                    filter: 'app.filter.sampling_su_code_search',
                    property: 'codeView.code',
                    hydra: false,
                ),
                'site' => new IriQueryParameter(property: 'site', targetClass: SamplingSite::class, hydra: false),
                'site[]' => new ArrayQueryParameter(property: 'site'),
            ],
        ),
    ],
    normalizationContext: ['groups' => ['sampling_su:acl:read']],
    denormalizationContext: ['groups' => ['sampling_su:create']],
    order: ['id' => 'DESC'],
)]
#[UniqueEntity(
    fields: ['site', 'number'],
    message: 'Duplicate [site, number] combination.',
)]
class SamplingStratigraphicUnit
{
    #[ORM\OneToOne(
        targetEntity: SamplingStratigraphicUnitCodeView::class,
        mappedBy: 'samplingStratigraphicUnit',
    )]
    private ?SamplingStratigraphicUnitCodeView $codeView = null;
    #[ORM\Id,
        ORM\GeneratedValue(strategy: 'SEQUENCE'),
        ORM\Column(type: 'bigint', unique: true)]
    #[SequenceGenerator(sequenceName: 'context_id_seq')]
    #[Groups([
        'sampling_su:acl:read',
        'sampling_su:export',
    ])]
    #[ApiProperty(required: true)]
    private int $id;

    #[ORM\ManyToOne(targetEntity: SamplingSite::class)]
    #[ORM\JoinColumn(name: 'site_id', nullable: false, onDelete: 'RESTRICT')]
    #[Groups([
        'sampling_su:acl:read',
        'sampling_su:create',
        'sampling_su:export',
        'sediment_core_depth:acl:read',
        'sediment_core_depth:stratigraphic_units:acl:read',
    ])]
    #[Assert\NotBlank]
    #[ApiProperty(required: true)]
    private SamplingSite $site;

    #[ORM\Column(type: 'integer')]
    #[Groups([
        'sampling_su:acl:read',
        'sampling_su:create',
        'sampling_su:export',
        'sediment_core_depth:stratigraphic_units:acl:read',
    ])]
    #[Assert\NotBlank]
    #[Assert\Positive]
    #[ApiProperty(required: true)]
    private int $number;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Groups([
        'sampling_su:acl:read',
        'sampling_su:create',
        'sampling_su:export',
    ])]
    private ?string $description = null;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Groups([
        'sampling_su:acl:read',
        'sampling_su:create',
        'sampling_su:export',
    ])]
    private ?string $interpretation = null;

    #[ORM\Column(type: 'smallint', nullable: true)]
    #[Groups([
        'sampling_su:acl:read',
        'sampling_su:create',
        'sampling_su:export',
    ])]
    #[Assert\GreaterThanOrEqual(value: -32768)]
    #[Assert\LessThanOrEqual(propertyPath: 'chronologyUpper')]
    private ?int $chronologyLower = null;

    #[ORM\Column(type: 'smallint', nullable: true)]
    #[Groups([
        'sampling_su:acl:read',
        'sampling_su:create',
        'sampling_su:export',
    ])]
    #[Assert\GreaterThanOrEqual(value: -32768)]
    #[Assert\GreaterThanOrEqual(propertyPath: 'chronologyLower')]
    private ?int $chronologyUpper = null;

    #[ORM\OneToMany(
        targetEntity: MediaObjectSamplingStratigraphicUnit::class,
        mappedBy: 'item',
        orphanRemoval: true
    )]
    private Collection $mediaObjects;

    #[ORM\OneToMany(targetEntity: SedimentCoreDepth::class, mappedBy: 'stratigraphicUnit')]
    private Collection $stratigraphicUnitSedimentCores;

    public function __construct()
    {
        $this->mediaObjects = new ArrayCollection();
        $this->stratigraphicUnitSedimentCores = new ArrayCollection();
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getSite(): SamplingSite
    {
        return $this->site;
    }

    public function setSite(SamplingSite $site): self
    {
        $this->site = $site;

        return $this;
    }

    public function getNumber(): int
    {
        return $this->number;
    }

    public function setNumber(int $number): self
    {
        $this->number = $number;

        return $this;
    }

    public function getChronologyLower(): ?int
    {
        return $this->chronologyLower;
    }

    public function setChronologyLower(?int $chronologyLower): self
    {
        $this->chronologyLower = $chronologyLower;

        return $this;
    }

    public function getChronologyUpper(): ?int
    {
        return $this->chronologyUpper;
    }

    public function setChronologyUpper(?int $chronologyUpper): self
    {
        $this->chronologyUpper = $chronologyUpper;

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

    public function getInterpretation(): ?string
    {
        return $this->interpretation;
    }

    public function setInterpretation(?string $interpretation): self
    {
        $this->interpretation = $interpretation;

        return $this;
    }

    public function getMediaObjects(): Collection
    {
        return $this->mediaObjects;
    }

    public function setMediaObjects(Collection $mediaObjects): self
    {
        $this->mediaObjects = $mediaObjects;

        return $this;
    }

    public function getStratigraphicUnitSedimentCores(): Collection
    {
        return $this->stratigraphicUnitSedimentCores;
    }

    public function setStratigraphicUnitSedimentCores(Collection $stratigraphicUnitSedimentCores): self
    {
        $this->stratigraphicUnitSedimentCores = $stratigraphicUnitSedimentCores;

        return $this;
    }

    #[Groups([
        'sampling_su:acl:read',
        'sampling_su:export',
        'sediment_core_depth:acl:read',
        'sediment_core_depth:export',
        'sediment_core_depth:stratigraphic_units:acl:read',
    ])]
    #[ApiProperty(required: true)]
    public function getCode(): string
    {
        return $this->codeView->getCode();
    }
}
