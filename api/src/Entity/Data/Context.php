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
use App\Doctrine\Filter\SearchContextFilter;
use App\Entity\Data\Join\Analysis\AnalysisContextBotany;
use App\Entity\Data\Join\Analysis\AnalysisContextZoo;
use App\Entity\Data\Join\ContextStratigraphicUnit;
use App\Entity\Data\View\Code\ContextCodeView;
use App\Metadata\QueryParameter\ArrayQueryParameter;
use App\Metadata\QueryParameter\ExactStringQueryParameter;
use App\Metadata\QueryParameter\ExistsQueryParameter;
use App\Metadata\QueryParameter\GrantedParentSiteQueryParameter;
use App\Metadata\QueryParameter\IntegerRangeQueryParameter;
use App\Metadata\QueryParameter\IriQueryParameter;
use App\Metadata\QueryParameter\RequestedOrderQueryParameter;
use App\Metadata\QueryParameter\UnaccentedQueryParameter;
use App\State\ContextPostProcessor;
use App\Validator as AppAssert;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\Mapping\Entity;
use Doctrine\ORM\Mapping\SequenceGenerator;
use Doctrine\ORM\Mapping\Table;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[Entity(repositoryClass: \App\Repository\ContextRepository::class)]
#[Table(
    name: 'contexts',
)]
#[AppAssert\NotReferenced(self::class, message: 'Cannot delete the context because it is referenced by: {{ classes }}.', groups: ['validation:context:delete'])]
#[ApiResource(
    shortName: 'Context',
    operations: [
        new Get(),
        new GetCollection(
            formats: ['csv' => 'text/csv', 'jsonld' => 'application/ld+json'],
            parameters: [
                // ------ stratigraphicUnit subresource (prefix: `contextStratigraphicUnits.stratigraphicUnit`)
                'contextStratigraphicUnits.stratigraphicUnit.area' => new ExactStringQueryParameter(property: 'contextStratigraphicUnits.stratigraphicUnit.area'),
                'contextStratigraphicUnits.stratigraphicUnit.area[]' => new ArrayQueryParameter(property: 'contextStratigraphicUnits.stratigraphicUnit.area'),
                'contextStratigraphicUnits.stratigraphicUnit.building' => new ExactStringQueryParameter(property: 'contextStratigraphicUnits.stratigraphicUnit.building'),
                'contextStratigraphicUnits.stratigraphicUnit.building[]' => new ArrayQueryParameter(property: 'contextStratigraphicUnits.stratigraphicUnit.building'),
                'contextStratigraphicUnits.stratigraphicUnit.chronologyLower' => new IntegerRangeQueryParameter(property: 'contextStratigraphicUnits.stratigraphicUnit.chronologyLower'),
                'contextStratigraphicUnits.stratigraphicUnit.chronologyLower[]' => new ArrayQueryParameter(property: 'contextStratigraphicUnits.stratigraphicUnit.chronologyLower', itemsSchema: ['type' => 'integer']),
                'contextStratigraphicUnits.stratigraphicUnit.chronologyUpper' => new IntegerRangeQueryParameter(property: 'contextStratigraphicUnits.stratigraphicUnit.chronologyUpper'),
                'contextStratigraphicUnits.stratigraphicUnit.chronologyUpper[]' => new ArrayQueryParameter(property: 'contextStratigraphicUnits.stratigraphicUnit.chronologyUpper', itemsSchema: ['type' => 'integer']),
                'contextStratigraphicUnits.stratigraphicUnit.description' => new UnaccentedQueryParameter(property: 'contextStratigraphicUnits.stratigraphicUnit.description'),
                'contextStratigraphicUnits.stratigraphicUnit.interpretation' => new UnaccentedQueryParameter(property: 'contextStratigraphicUnits.stratigraphicUnit.interpretation'),
                'contextStratigraphicUnits.stratigraphicUnit.number' => new IntegerRangeQueryParameter(property: 'contextStratigraphicUnits.stratigraphicUnit.number'),
                'contextStratigraphicUnits.stratigraphicUnit.number[]' => new ArrayQueryParameter(property: 'contextStratigraphicUnits.stratigraphicUnit.number', itemsSchema: ['type' => 'integer']),
                'contextStratigraphicUnits.stratigraphicUnit.site' => new IriQueryParameter(property: 'contextStratigraphicUnits.stratigraphicUnit.site', targetClass: ArchaeologicalSite::class),
                'contextStratigraphicUnits.stratigraphicUnit.site[]' => new ArrayQueryParameter(property: 'contextStratigraphicUnits.stratigraphicUnit.site'),
                'contextStratigraphicUnits.stratigraphicUnit.year' => new IntegerRangeQueryParameter(property: 'contextStratigraphicUnits.stratigraphicUnit.year'),
                'contextStratigraphicUnits.stratigraphicUnit.year[]' => new ArrayQueryParameter(property: 'contextStratigraphicUnits.stratigraphicUnit.year', itemsSchema: ['type' => 'integer']),
                'exists[contextStratigraphicUnits.stratigraphicUnit.chronologyLower]' => new ExistsQueryParameter(property: 'contextStratigraphicUnits.stratigraphicUnit.chronologyLower'),
                'exists[contextStratigraphicUnits.stratigraphicUnit.chronologyUpper]' => new ExistsQueryParameter(property: 'contextStratigraphicUnits.stratigraphicUnit.chronologyUpper'),
                'exists[contextStratigraphicUnits.stratigraphicUnit.description]' => new ExistsQueryParameter(property: 'contextStratigraphicUnits.stratigraphicUnit.description'),
                'exists[contextStratigraphicUnits.stratigraphicUnit.interpretation]' => new ExistsQueryParameter(property: 'contextStratigraphicUnits.stratigraphicUnit.interpretation'),
                // ------
                'description' => new UnaccentedQueryParameter(property: 'description'),
                'exists[description]' => new ExistsQueryParameter(property: 'description'),
                'granted' => new GrantedParentSiteQueryParameter('contexts'),
                'name' => new UnaccentedQueryParameter(property: 'name'),
                'search' => new QueryParameter(
                    filter: SearchContextFilter::class,
                    property: 'search',
                ),
                'site' => new IriQueryParameter(property: 'site', targetClass: ArchaeologicalSite::class),
                'site[]' => new ArrayQueryParameter(property: 'site'),
                'type' => new ExactStringQueryParameter(property: 'type'),
                'type[]' => new ArrayQueryParameter(property: 'type'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[name]' => new RequestedOrderQueryParameter(property: 'name'),
                'order[site.code]' => new RequestedOrderQueryParameter(property: 'site.code'),
                'order[type]' => new RequestedOrderQueryParameter(property: 'type'),
            ],
        ),
        new GetCollection(
            uriTemplate: '/archaeological_sites/{parentId}/contexts',
            formats: ['csv' => 'text/csv', 'jsonld' => 'application/ld+json'],
            uriVariables: [
                'parentId' => new Link(
                    toProperty: 'site',
                    fromClass: ArchaeologicalSite::class,
                ),
            ],
            parameters: [
                // ------ stratigraphicUnit subresource (prefix: `contextStratigraphicUnits.stratigraphicUnit`)
                'contextStratigraphicUnits.stratigraphicUnit.area' => new ExactStringQueryParameter(property: 'contextStratigraphicUnits.stratigraphicUnit.area'),
                'contextStratigraphicUnits.stratigraphicUnit.area[]' => new ArrayQueryParameter(property: 'contextStratigraphicUnits.stratigraphicUnit.area'),
                'contextStratigraphicUnits.stratigraphicUnit.building' => new ExactStringQueryParameter(property: 'contextStratigraphicUnits.stratigraphicUnit.building'),
                'contextStratigraphicUnits.stratigraphicUnit.building[]' => new ArrayQueryParameter(property: 'contextStratigraphicUnits.stratigraphicUnit.building'),
                'contextStratigraphicUnits.stratigraphicUnit.chronologyLower' => new IntegerRangeQueryParameter(property: 'contextStratigraphicUnits.stratigraphicUnit.chronologyLower'),
                'contextStratigraphicUnits.stratigraphicUnit.chronologyLower[]' => new ArrayQueryParameter(property: 'contextStratigraphicUnits.stratigraphicUnit.chronologyLower', itemsSchema: ['type' => 'integer']),
                'contextStratigraphicUnits.stratigraphicUnit.chronologyUpper' => new IntegerRangeQueryParameter(property: 'contextStratigraphicUnits.stratigraphicUnit.chronologyUpper'),
                'contextStratigraphicUnits.stratigraphicUnit.chronologyUpper[]' => new ArrayQueryParameter(property: 'contextStratigraphicUnits.stratigraphicUnit.chronologyUpper', itemsSchema: ['type' => 'integer']),
                'contextStratigraphicUnits.stratigraphicUnit.description' => new UnaccentedQueryParameter(property: 'contextStratigraphicUnits.stratigraphicUnit.description'),
                'contextStratigraphicUnits.stratigraphicUnit.interpretation' => new UnaccentedQueryParameter(property: 'contextStratigraphicUnits.stratigraphicUnit.interpretation'),
                'contextStratigraphicUnits.stratigraphicUnit.number' => new IntegerRangeQueryParameter(property: 'contextStratigraphicUnits.stratigraphicUnit.number'),
                'contextStratigraphicUnits.stratigraphicUnit.number[]' => new ArrayQueryParameter(property: 'contextStratigraphicUnits.stratigraphicUnit.number', itemsSchema: ['type' => 'integer']),
                'contextStratigraphicUnits.stratigraphicUnit.site' => new IriQueryParameter(property: 'contextStratigraphicUnits.stratigraphicUnit.site', targetClass: ArchaeologicalSite::class),
                'contextStratigraphicUnits.stratigraphicUnit.site[]' => new ArrayQueryParameter(property: 'contextStratigraphicUnits.stratigraphicUnit.site'),
                'contextStratigraphicUnits.stratigraphicUnit.year' => new IntegerRangeQueryParameter(property: 'contextStratigraphicUnits.stratigraphicUnit.year'),
                'contextStratigraphicUnits.stratigraphicUnit.year[]' => new ArrayQueryParameter(property: 'contextStratigraphicUnits.stratigraphicUnit.year', itemsSchema: ['type' => 'integer']),
                'exists[contextStratigraphicUnits.stratigraphicUnit.chronologyLower]' => new ExistsQueryParameter(property: 'contextStratigraphicUnits.stratigraphicUnit.chronologyLower'),
                'exists[contextStratigraphicUnits.stratigraphicUnit.chronologyUpper]' => new ExistsQueryParameter(property: 'contextStratigraphicUnits.stratigraphicUnit.chronologyUpper'),
                'exists[contextStratigraphicUnits.stratigraphicUnit.description]' => new ExistsQueryParameter(property: 'contextStratigraphicUnits.stratigraphicUnit.description'),
                'exists[contextStratigraphicUnits.stratigraphicUnit.interpretation]' => new ExistsQueryParameter(property: 'contextStratigraphicUnits.stratigraphicUnit.interpretation'),
                // ------
                'description' => new UnaccentedQueryParameter(property: 'description'),
                'exists[description]' => new ExistsQueryParameter(property: 'description'),
                'granted' => new GrantedParentSiteQueryParameter('contexts'),
                'name' => new UnaccentedQueryParameter(property: 'name'),
                'search' => new QueryParameter(
                    filter: SearchContextFilter::class,
                    property: 'search',
                ),
                'site' => new IriQueryParameter(property: 'site', targetClass: ArchaeologicalSite::class),
                'site[]' => new ArrayQueryParameter(property: 'site'),
                'type' => new ExactStringQueryParameter(property: 'type'),
                'type[]' => new ArrayQueryParameter(property: 'type'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[name]' => new RequestedOrderQueryParameter(property: 'name'),
                'order[site.code]' => new RequestedOrderQueryParameter(property: 'site.code'),
                'order[type]' => new RequestedOrderQueryParameter(property: 'type'),
            ],
        ),
        new Post(
            denormalizationContext: ['groups' => ['context:create']],
            securityPostDenormalize: 'is_granted("create", object)',
            validationContext: ['groups' => ['validation:context:create']],
            processor: ContextPostProcessor::class,
        ),
        new Patch(
            denormalizationContext: ['groups' => ['context:update']],
            security: 'is_granted("update", object)',
            validationContext: ['groups' => ['validation:context:update']],
        ),
        new Delete(
            security: 'is_granted("delete", object)',
            validationContext: ['groups' => ['validation:context:delete']],
            validate: true,
        ),
    ],
    routePrefix: 'data',
    normalizationContext: ['groups' => ['context:acl:read']],
    order: ['id' => 'DESC'],
)]
#[UniqueEntity(
    fields: ['site', 'name'],
    message: 'Duplicate [site, name] combination.',
    groups: ['validation:su:create']
)]
class Context
{
    #[ORM\OneToOne(
        targetEntity: ContextCodeView::class,
        mappedBy: 'context',
    )]
    private ?ContextCodeView $codeView = null;
    #[ORM\Id,
        ORM\GeneratedValue(strategy: 'SEQUENCE'),
        ORM\Column(type: 'bigint', unique: true)]
    #[SequenceGenerator(sequenceName: 'context_id_seq')]
    #[Groups([
        'context:acl:read',
        'context:export',
        'context_stratigraphic_unit:acl:read',
    ])]
    #[ApiProperty(required: true)]
    private int $id;

    #[ORM\Column(type: 'string')]
    #[Groups([
        'context:acl:read',
        'context:export',
        'context_stratigraphic_unit:acl:read',
        'context:create',
        'context:update',
    ])]
    #[Assert\NotBlank(groups: [
        'validation:context:create',
        'validation:context:update',
    ])]
    private string $type;

    #[ORM\ManyToOne(targetEntity: ArchaeologicalSite::class)]
    #[ORM\JoinColumn(name: 'site_id', nullable: false, onDelete: 'RESTRICT')]
    #[Groups([
        'context:acl:read',
        'context:export',
        'context_stratigraphic_unit:acl:read',
        'context:create',
        'context:update',
    ])]
    #[Assert\NotBlank(groups: [
        'validation:context:create',
        'validation:context:update',
    ])]
    private ArchaeologicalSite $site;

    #[ORM\OneToMany(targetEntity: ContextStratigraphicUnit::class, mappedBy: 'context')]
    private Collection $contextStratigraphicUnits;

    #[ORM\OneToMany(targetEntity: AnalysisContextBotany::class, mappedBy: 'subject')]
    private Collection $botanyAnalyses;

    #[ORM\OneToMany(targetEntity: AnalysisContextZoo::class, mappedBy: 'subject')]
    private Collection $zooAnalyses;

    #[ORM\Column(type: 'string')]
    #[Groups([
        'context:acl:read',
        'context:export',
        'context_stratigraphic_unit:acl:read',
        'context:create',
        'context:update',
    ])]
    #[Assert\NotBlank(groups: [
        'validation:context:create',
        'validation:context:update',
    ])]
    private string $name;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Groups([
        'context:acl:read',
        'context:export',
        'context:create',
        'context:update',
    ])]
    private ?string $description;

    #[Groups(['context:create'])]
    #[Assert\NotBlank(groups: ['validation:context:create'])]
    private StratigraphicUnit $stratigraphicUnit;

    public function __construct()
    {
        $this->contextStratigraphicUnits = new ArrayCollection();
        $this->botanyAnalyses = new ArrayCollection();
        $this->zooAnalyses = new ArrayCollection();
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function setType(string $type): Context
    {
        $this->type = $type;

        return $this;
    }

    public function getSite(): ArchaeologicalSite
    {
        return $this->site;
    }

    public function setSite(ArchaeologicalSite $site): Context
    {
        $this->site = $site;

        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): Context
    {
        $this->name = $name;

        return $this;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $description): Context
    {
        $this->description = $description;

        return $this;
    }

    public function getStratigraphicUnit(): ?StratigraphicUnit
    {
        return $this->stratigraphicUnit ?? null;
    }

    public function setStratigraphicUnit(StratigraphicUnit $stratigraphicUnit): Context
    {
        $this->stratigraphicUnit = $stratigraphicUnit;

        return $this;
    }

    public function getContextStratigraphicUnits(): Collection
    {
        return $this->contextStratigraphicUnits;
    }

    public function setContextStratigraphicUnits(Collection $contextStratigraphicUnits): Context
    {
        $this->contextStratigraphicUnits = $contextStratigraphicUnits;

        return $this;
    }

    public function getBotanyAnalyses(): Collection
    {
        return $this->botanyAnalyses;
    }

    public function setBotanyAnalyses(Collection $botanyAnalyses): Context
    {
        $this->botanyAnalyses = $botanyAnalyses;

        return $this;
    }

    public function getZooAnalyses(): Collection
    {
        return $this->zooAnalyses;
    }

    public function setZooAnalyses(Collection $zooAnalyses): Context
    {
        $this->zooAnalyses = $zooAnalyses;

        return $this;
    }

    #[Groups([
        'context:acl:read',
        'context:export',
        'context_stratigraphic_unit:acl:read',
    ])]
    public function getCode(): string
    {
        return $this->codeView->getCode();
    }
}
