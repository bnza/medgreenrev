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
use App\Entity\Data\Join\Analysis\AnalysisSample;
use App\Entity\Data\Join\Analysis\AnalysisSampleBotany;
use App\Entity\Data\Join\Analysis\AnalysisSampleMicrostratigraphy;
use App\Entity\Data\Join\SampleStratigraphicUnit;
use App\Entity\Data\View\Code\SampleCodeView;
use App\Entity\Vocabulary\Analysis\Type as AnalysisType;
use App\Entity\Vocabulary\Sample\Type;
use App\Metadata\QueryParameter\ArrayQueryParameter;
use App\Metadata\QueryParameter\ExactStringQueryParameter;
use App\Metadata\QueryParameter\ExistsQueryParameter;
use App\Metadata\QueryParameter\GrantedParentSiteQueryParameter;
use App\Metadata\QueryParameter\IntegerExactQueryParameter;
use App\Metadata\QueryParameter\IntegerRangeQueryParameter;
use App\Metadata\QueryParameter\IriQueryParameter;
use App\Metadata\QueryParameter\PartialStringQueryParameter;
use App\Metadata\QueryParameter\RequestedOrderQueryParameter;
use App\Metadata\QueryParameter\UnaccentedQueryParameter;
use App\State\SamplePostProcessor;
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

#[Entity(repositoryClass: \App\Repository\SampleRepository::class)]
#[Table(
    name: 'samples',
)]
#[AppAssert\NotReferenced(self::class, message: 'Cannot delete the sample because it is referenced by: {{ classes }}.', groups: ['validation:sample:delete'])]
#[ORM\UniqueConstraint(columns: ['site_id', 'type_id', 'year', 'number'])]
#[ORM\HasLifecycleCallbacks]
#[ApiResource(
    operations: [
        new Get(),
        new GetCollection(
            formats: ['jsonld' => 'application/ld+json', 'csv' => 'text/csv'],
            parameters: [
                // ------ analyses subresource (prefix: `analysesMicrostratigraphicUnits.analysis`)
                'analysesMicrostratigraphicUnits.analysis.createdBy.email' => new ExactStringQueryParameter(property: 'analysesMicrostratigraphicUnits.analysis.createdBy.email'),
                'analysesMicrostratigraphicUnits.analysis.createdBy.email[]' => new ArrayQueryParameter(property: 'analysesMicrostratigraphicUnits.analysis.createdBy.email'),
                'analysesMicrostratigraphicUnits.analysis.identifier' => new PartialStringQueryParameter(property: 'analysesMicrostratigraphicUnits.analysis.identifier'),
                'analysesMicrostratigraphicUnits.analysis.laboratory' => new PartialStringQueryParameter(property: 'analysesMicrostratigraphicUnits.analysis.laboratory'),
                'analysesMicrostratigraphicUnits.analysis.responsible' => new PartialStringQueryParameter(property: 'analysesMicrostratigraphicUnits.analysis.responsible'),
                'analysesMicrostratigraphicUnits.analysis.status' => new IntegerExactQueryParameter(property: 'analysesMicrostratigraphicUnits.analysis.status'),
                'analysesMicrostratigraphicUnits.analysis.status[]' => new ArrayQueryParameter(property: 'analysesMicrostratigraphicUnits.analysis.status', itemsSchema: ['type' => 'integer']),
                'analysesMicrostratigraphicUnits.analysis.summary' => new UnaccentedQueryParameter(property: 'analysesMicrostratigraphicUnits.analysis.summary'),
                'analysesMicrostratigraphicUnits.analysis.type' => new IriQueryParameter(property: 'analysesMicrostratigraphicUnits.analysis.type', targetClass: AnalysisType::class),
                'analysesMicrostratigraphicUnits.analysis.type[]' => new ArrayQueryParameter(property: 'analysesMicrostratigraphicUnits.analysis.type'),
                'analysesMicrostratigraphicUnits.analysis.type.code' => new ExactStringQueryParameter(property: 'analysesMicrostratigraphicUnits.analysis.type.code'),
                'analysesMicrostratigraphicUnits.analysis.type.code[]' => new ArrayQueryParameter(property: 'analysesMicrostratigraphicUnits.analysis.type.code'),
                'analysesMicrostratigraphicUnits.analysis.type.group' => new ExactStringQueryParameter(property: 'analysesMicrostratigraphicUnits.analysis.type.group'),
                'analysesMicrostratigraphicUnits.analysis.type.group[]' => new ArrayQueryParameter(property: 'analysesMicrostratigraphicUnits.analysis.type.group'),
                'analysesMicrostratigraphicUnits.analysis.year' => new IntegerRangeQueryParameter(property: 'analysesMicrostratigraphicUnits.analysis.year'),
                'analysesMicrostratigraphicUnits.analysis.year[]' => new ArrayQueryParameter(property: 'analysesMicrostratigraphicUnits.analysis.year', itemsSchema: ['type' => 'integer']),
                'exists[analysesMicrostratigraphicUnits.analysis.laboratory]' => new ExistsQueryParameter(property: 'analysesMicrostratigraphicUnits.analysis.laboratory'),
                'exists[analysesMicrostratigraphicUnits.analysis.responsible]' => new ExistsQueryParameter(property: 'analysesMicrostratigraphicUnits.analysis.responsible'),
                'exists[analysesMicrostratigraphicUnits.analysis.summary]' => new ExistsQueryParameter(property: 'analysesMicrostratigraphicUnits.analysis.summary'),
                // ------ stratigraphicUnit subresource (prefix: `sampleStratigraphicUnits.stratigraphicUnit`)
                'exists[sampleStratigraphicUnits.stratigraphicUnit.chronologyLower]' => new ExistsQueryParameter(property: 'sampleStratigraphicUnits.stratigraphicUnit.chronologyLower'),
                'exists[sampleStratigraphicUnits.stratigraphicUnit.chronologyUpper]' => new ExistsQueryParameter(property: 'sampleStratigraphicUnits.stratigraphicUnit.chronologyUpper'),
                'exists[sampleStratigraphicUnits.stratigraphicUnit.description]' => new ExistsQueryParameter(property: 'sampleStratigraphicUnits.stratigraphicUnit.description'),
                'exists[sampleStratigraphicUnits.stratigraphicUnit.interpretation]' => new ExistsQueryParameter(property: 'sampleStratigraphicUnits.stratigraphicUnit.interpretation'),
                'sampleStratigraphicUnits.stratigraphicUnit.area' => new ExactStringQueryParameter(property: 'sampleStratigraphicUnits.stratigraphicUnit.area'),
                'sampleStratigraphicUnits.stratigraphicUnit.area[]' => new ArrayQueryParameter(property: 'sampleStratigraphicUnits.stratigraphicUnit.area'),
                'sampleStratigraphicUnits.stratigraphicUnit.building' => new ExactStringQueryParameter(property: 'sampleStratigraphicUnits.stratigraphicUnit.building'),
                'sampleStratigraphicUnits.stratigraphicUnit.building[]' => new ArrayQueryParameter(property: 'sampleStratigraphicUnits.stratigraphicUnit.building'),
                'sampleStratigraphicUnits.stratigraphicUnit.chronologyLower' => new IntegerRangeQueryParameter(property: 'sampleStratigraphicUnits.stratigraphicUnit.chronologyLower'),
                'sampleStratigraphicUnits.stratigraphicUnit.chronologyLower[]' => new ArrayQueryParameter(property: 'sampleStratigraphicUnits.stratigraphicUnit.chronologyLower', itemsSchema: ['type' => 'integer']),
                'sampleStratigraphicUnits.stratigraphicUnit.chronologyUpper' => new IntegerRangeQueryParameter(property: 'sampleStratigraphicUnits.stratigraphicUnit.chronologyUpper'),
                'sampleStratigraphicUnits.stratigraphicUnit.chronologyUpper[]' => new ArrayQueryParameter(property: 'sampleStratigraphicUnits.stratigraphicUnit.chronologyUpper', itemsSchema: ['type' => 'integer']),
                'sampleStratigraphicUnits.stratigraphicUnit.description' => new UnaccentedQueryParameter(property: 'sampleStratigraphicUnits.stratigraphicUnit.description'),
                'sampleStratigraphicUnits.stratigraphicUnit.interpretation' => new UnaccentedQueryParameter(property: 'sampleStratigraphicUnits.stratigraphicUnit.interpretation'),
                'sampleStratigraphicUnits.stratigraphicUnit.number' => new IntegerRangeQueryParameter(property: 'sampleStratigraphicUnits.stratigraphicUnit.number'),
                'sampleStratigraphicUnits.stratigraphicUnit.number[]' => new ArrayQueryParameter(property: 'sampleStratigraphicUnits.stratigraphicUnit.number', itemsSchema: ['type' => 'integer']),
                'sampleStratigraphicUnits.stratigraphicUnit.site' => new IriQueryParameter(property: 'sampleStratigraphicUnits.stratigraphicUnit.site', targetClass: ArchaeologicalSite::class),
                'sampleStratigraphicUnits.stratigraphicUnit.site[]' => new ArrayQueryParameter(property: 'sampleStratigraphicUnits.stratigraphicUnit.site'),
                'sampleStratigraphicUnits.stratigraphicUnit.year' => new IntegerRangeQueryParameter(property: 'sampleStratigraphicUnits.stratigraphicUnit.year'),
                'sampleStratigraphicUnits.stratigraphicUnit.year[]' => new ArrayQueryParameter(property: 'sampleStratigraphicUnits.stratigraphicUnit.year', itemsSchema: ['type' => 'integer']),
                // ------
                'analyses.summary' => new PartialStringQueryParameter(property: 'analyses.summary'),
                'analysesMicrostratigraphicUnits.summary' => new PartialStringQueryParameter(property: 'analysesMicrostratigraphicUnits.summary'),
                'description' => new UnaccentedQueryParameter(property: 'description'),
                'exists[analyses.summary]' => new ExistsQueryParameter(property: 'analyses.summary'),
                'exists[analysesMicrostratigraphicUnits]' => new ExistsQueryParameter(property: 'analysesMicrostratigraphicUnits'),
                'exists[analysesMicrostratigraphicUnits.summary]' => new ExistsQueryParameter(property: 'analysesMicrostratigraphicUnits.summary'),
                'exists[description]' => new ExistsQueryParameter(property: 'description'),
                'exists[sampleStratigraphicUnits]' => new ExistsQueryParameter(property: 'sampleStratigraphicUnits'),
                'exists[year]' => new ExistsQueryParameter(property: 'year'),
                'granted' => new GrantedParentSiteQueryParameter('samples'),
                'number' => new IntegerRangeQueryParameter(property: 'number'),
                'number[]' => new ArrayQueryParameter(property: 'number', itemsSchema: ['type' => 'integer']),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[number]' => new RequestedOrderQueryParameter(property: 'number'),
                'order[site.code]' => new RequestedOrderQueryParameter(property: 'site.code'),
                'order[type.code]' => new RequestedOrderQueryParameter(property: 'type.code'),
                'order[type.value]' => new RequestedOrderQueryParameter(property: 'type.value'),
                'order[year]' => new RequestedOrderQueryParameter(property: 'year'),
                'sampleStratigraphicUnits.stratigraphicUnit' => new IriQueryParameter(property: 'sampleStratigraphicUnits.stratigraphicUnit', targetClass: StratigraphicUnit::class),
                'sampleStratigraphicUnits.stratigraphicUnit[]' => new ArrayQueryParameter(property: 'sampleStratigraphicUnits.stratigraphicUnit'),
                'search' => new QueryParameter(
                    filter: 'app.filter.sample_code_search',
                    property: 'codeView.code',
                ),
                'site' => new IriQueryParameter(property: 'site', targetClass: ArchaeologicalSite::class),
                'site[]' => new ArrayQueryParameter(property: 'site'),
                'type' => new IriQueryParameter(property: 'type', targetClass: Type::class),
                'type[]' => new ArrayQueryParameter(property: 'type'),
                'year' => new IntegerRangeQueryParameter(property: 'year'),
                'year[]' => new ArrayQueryParameter(property: 'year', itemsSchema: ['type' => 'integer']),
            ],
        ),
        new GetCollection(
            uriTemplate: '/archaeological_sites/{parentId}/samples',
            formats: ['jsonld' => 'application/ld+json', 'csv' => 'text/csv'],
            uriVariables: [
                'parentId' => new Link(
                    toProperty: 'site',
                    fromClass: ArchaeologicalSite::class,
                ),
            ],
            parameters: [
                // ------ analyses subresource (prefix: `analysesMicrostratigraphicUnits.analysis`)
                'analysesMicrostratigraphicUnits.analysis.createdBy.email' => new ExactStringQueryParameter(property: 'analysesMicrostratigraphicUnits.analysis.createdBy.email'),
                'analysesMicrostratigraphicUnits.analysis.createdBy.email[]' => new ArrayQueryParameter(property: 'analysesMicrostratigraphicUnits.analysis.createdBy.email'),
                'analysesMicrostratigraphicUnits.analysis.identifier' => new PartialStringQueryParameter(property: 'analysesMicrostratigraphicUnits.analysis.identifier'),
                'analysesMicrostratigraphicUnits.analysis.laboratory' => new PartialStringQueryParameter(property: 'analysesMicrostratigraphicUnits.analysis.laboratory'),
                'analysesMicrostratigraphicUnits.analysis.responsible' => new PartialStringQueryParameter(property: 'analysesMicrostratigraphicUnits.analysis.responsible'),
                'analysesMicrostratigraphicUnits.analysis.status' => new IntegerExactQueryParameter(property: 'analysesMicrostratigraphicUnits.analysis.status'),
                'analysesMicrostratigraphicUnits.analysis.status[]' => new ArrayQueryParameter(property: 'analysesMicrostratigraphicUnits.analysis.status', itemsSchema: ['type' => 'integer']),
                'analysesMicrostratigraphicUnits.analysis.summary' => new UnaccentedQueryParameter(property: 'analysesMicrostratigraphicUnits.analysis.summary'),
                'analysesMicrostratigraphicUnits.analysis.type' => new IriQueryParameter(property: 'analysesMicrostratigraphicUnits.analysis.type', targetClass: AnalysisType::class),
                'analysesMicrostratigraphicUnits.analysis.type[]' => new ArrayQueryParameter(property: 'analysesMicrostratigraphicUnits.analysis.type'),
                'analysesMicrostratigraphicUnits.analysis.type.code' => new ExactStringQueryParameter(property: 'analysesMicrostratigraphicUnits.analysis.type.code'),
                'analysesMicrostratigraphicUnits.analysis.type.code[]' => new ArrayQueryParameter(property: 'analysesMicrostratigraphicUnits.analysis.type.code'),
                'analysesMicrostratigraphicUnits.analysis.type.group' => new ExactStringQueryParameter(property: 'analysesMicrostratigraphicUnits.analysis.type.group'),
                'analysesMicrostratigraphicUnits.analysis.type.group[]' => new ArrayQueryParameter(property: 'analysesMicrostratigraphicUnits.analysis.type.group'),
                'analysesMicrostratigraphicUnits.analysis.year' => new IntegerRangeQueryParameter(property: 'analysesMicrostratigraphicUnits.analysis.year'),
                'analysesMicrostratigraphicUnits.analysis.year[]' => new ArrayQueryParameter(property: 'analysesMicrostratigraphicUnits.analysis.year', itemsSchema: ['type' => 'integer']),
                'exists[analysesMicrostratigraphicUnits.analysis.laboratory]' => new ExistsQueryParameter(property: 'analysesMicrostratigraphicUnits.analysis.laboratory'),
                'exists[analysesMicrostratigraphicUnits.analysis.responsible]' => new ExistsQueryParameter(property: 'analysesMicrostratigraphicUnits.analysis.responsible'),
                'exists[analysesMicrostratigraphicUnits.analysis.summary]' => new ExistsQueryParameter(property: 'analysesMicrostratigraphicUnits.analysis.summary'),
                // ------ stratigraphicUnit subresource (prefix: `sampleStratigraphicUnits.stratigraphicUnit`)
                'exists[sampleStratigraphicUnits.stratigraphicUnit.chronologyLower]' => new ExistsQueryParameter(property: 'sampleStratigraphicUnits.stratigraphicUnit.chronologyLower'),
                'exists[sampleStratigraphicUnits.stratigraphicUnit.chronologyUpper]' => new ExistsQueryParameter(property: 'sampleStratigraphicUnits.stratigraphicUnit.chronologyUpper'),
                'exists[sampleStratigraphicUnits.stratigraphicUnit.description]' => new ExistsQueryParameter(property: 'sampleStratigraphicUnits.stratigraphicUnit.description'),
                'exists[sampleStratigraphicUnits.stratigraphicUnit.interpretation]' => new ExistsQueryParameter(property: 'sampleStratigraphicUnits.stratigraphicUnit.interpretation'),
                'sampleStratigraphicUnits.stratigraphicUnit.area' => new ExactStringQueryParameter(property: 'sampleStratigraphicUnits.stratigraphicUnit.area'),
                'sampleStratigraphicUnits.stratigraphicUnit.area[]' => new ArrayQueryParameter(property: 'sampleStratigraphicUnits.stratigraphicUnit.area'),
                'sampleStratigraphicUnits.stratigraphicUnit.building' => new ExactStringQueryParameter(property: 'sampleStratigraphicUnits.stratigraphicUnit.building'),
                'sampleStratigraphicUnits.stratigraphicUnit.building[]' => new ArrayQueryParameter(property: 'sampleStratigraphicUnits.stratigraphicUnit.building'),
                'sampleStratigraphicUnits.stratigraphicUnit.chronologyLower' => new IntegerRangeQueryParameter(property: 'sampleStratigraphicUnits.stratigraphicUnit.chronologyLower'),
                'sampleStratigraphicUnits.stratigraphicUnit.chronologyLower[]' => new ArrayQueryParameter(property: 'sampleStratigraphicUnits.stratigraphicUnit.chronologyLower', itemsSchema: ['type' => 'integer']),
                'sampleStratigraphicUnits.stratigraphicUnit.chronologyUpper' => new IntegerRangeQueryParameter(property: 'sampleStratigraphicUnits.stratigraphicUnit.chronologyUpper'),
                'sampleStratigraphicUnits.stratigraphicUnit.chronologyUpper[]' => new ArrayQueryParameter(property: 'sampleStratigraphicUnits.stratigraphicUnit.chronologyUpper', itemsSchema: ['type' => 'integer']),
                'sampleStratigraphicUnits.stratigraphicUnit.description' => new UnaccentedQueryParameter(property: 'sampleStratigraphicUnits.stratigraphicUnit.description'),
                'sampleStratigraphicUnits.stratigraphicUnit.interpretation' => new UnaccentedQueryParameter(property: 'sampleStratigraphicUnits.stratigraphicUnit.interpretation'),
                'sampleStratigraphicUnits.stratigraphicUnit.number' => new IntegerRangeQueryParameter(property: 'sampleStratigraphicUnits.stratigraphicUnit.number'),
                'sampleStratigraphicUnits.stratigraphicUnit.number[]' => new ArrayQueryParameter(property: 'sampleStratigraphicUnits.stratigraphicUnit.number', itemsSchema: ['type' => 'integer']),
                'sampleStratigraphicUnits.stratigraphicUnit.site' => new IriQueryParameter(property: 'sampleStratigraphicUnits.stratigraphicUnit.site', targetClass: ArchaeologicalSite::class),
                'sampleStratigraphicUnits.stratigraphicUnit.site[]' => new ArrayQueryParameter(property: 'sampleStratigraphicUnits.stratigraphicUnit.site'),
                'sampleStratigraphicUnits.stratigraphicUnit.year' => new IntegerRangeQueryParameter(property: 'sampleStratigraphicUnits.stratigraphicUnit.year'),
                'sampleStratigraphicUnits.stratigraphicUnit.year[]' => new ArrayQueryParameter(property: 'sampleStratigraphicUnits.stratigraphicUnit.year', itemsSchema: ['type' => 'integer']),
                // ------
                'analyses.summary' => new PartialStringQueryParameter(property: 'analyses.summary'),
                'analysesMicrostratigraphicUnits.summary' => new PartialStringQueryParameter(property: 'analysesMicrostratigraphicUnits.summary'),
                'description' => new UnaccentedQueryParameter(property: 'description'),
                'exists[analyses.summary]' => new ExistsQueryParameter(property: 'analyses.summary'),
                'exists[analysesMicrostratigraphicUnits]' => new ExistsQueryParameter(property: 'analysesMicrostratigraphicUnits'),
                'exists[analysesMicrostratigraphicUnits.summary]' => new ExistsQueryParameter(property: 'analysesMicrostratigraphicUnits.summary'),
                'exists[description]' => new ExistsQueryParameter(property: 'description'),
                'exists[sampleStratigraphicUnits]' => new ExistsQueryParameter(property: 'sampleStratigraphicUnits'),
                'exists[year]' => new ExistsQueryParameter(property: 'year'),
                'granted' => new GrantedParentSiteQueryParameter('samples'),
                'number' => new IntegerRangeQueryParameter(property: 'number'),
                'number[]' => new ArrayQueryParameter(property: 'number', itemsSchema: ['type' => 'integer']),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[number]' => new RequestedOrderQueryParameter(property: 'number'),
                'order[site.code]' => new RequestedOrderQueryParameter(property: 'site.code'),
                'order[type.code]' => new RequestedOrderQueryParameter(property: 'type.code'),
                'order[type.value]' => new RequestedOrderQueryParameter(property: 'type.value'),
                'order[year]' => new RequestedOrderQueryParameter(property: 'year'),
                'sampleStratigraphicUnits.stratigraphicUnit' => new IriQueryParameter(property: 'sampleStratigraphicUnits.stratigraphicUnit', targetClass: StratigraphicUnit::class),
                'sampleStratigraphicUnits.stratigraphicUnit[]' => new ArrayQueryParameter(property: 'sampleStratigraphicUnits.stratigraphicUnit'),
                'search' => new QueryParameter(
                    filter: 'app.filter.sample_code_search',
                    property: 'codeView.code',
                ),
                'site' => new IriQueryParameter(property: 'site', targetClass: ArchaeologicalSite::class),
                'site[]' => new ArrayQueryParameter(property: 'site'),
                'type' => new IriQueryParameter(property: 'type', targetClass: Type::class),
                'type[]' => new ArrayQueryParameter(property: 'type'),
                'year' => new IntegerRangeQueryParameter(property: 'year'),
                'year[]' => new ArrayQueryParameter(property: 'year', itemsSchema: ['type' => 'integer']),
            ],
        ),
        new Post(
            denormalizationContext: ['groups' => ['sample:create']],
            securityPostDenormalize: 'is_granted("create", object)',
            validationContext: ['groups' => ['validation:sample:create']],
            processor: SamplePostProcessor::class,
        ),
        new Patch(
            denormalizationContext: ['groups' => ['sample:update']],
            security: 'is_granted("update", object)',
            validationContext: ['groups' => ['validation:sample:update']],
        ),
        new Delete(
            security: 'is_granted("delete", object)',
            validationContext: ['groups' => ['validation:sample:delete']],
            validate: true,
        ),
    ],
    routePrefix: 'data',
    normalizationContext: ['groups' => ['sample:acl:read']],
    order: ['id' => 'DESC'],
)]
#[UniqueEntity(
    fields: ['site', 'type', 'year', 'number'],
    message: 'Duplicate [site, type, year, number] combination.',
    groups: ['validation:sample:create']
)]
class Sample
{
    #[ORM\OneToOne(
        targetEntity: SampleCodeView::class,
        mappedBy: 'sample',
    )]
    private ?SampleCodeView $codeView = null;
    #[ORM\Id,
        ORM\GeneratedValue(strategy: 'SEQUENCE'),
        ORM\Column(type: 'bigint', unique: true)]
    #[SequenceGenerator(sequenceName: 'context_id_seq')]
    #[Groups([
        'sample:acl:read',
        'sample:export',
    ])]
    #[ApiProperty(required: true)]
    private int $id;

    #[ORM\ManyToOne(targetEntity: ArchaeologicalSite::class)]
    #[ORM\JoinColumn(name: 'site_id', nullable: false, onDelete: 'RESTRICT')]
    #[Groups([
        'sample:acl:read',
        'sample:export',
        'sample:create',
        'sample:update',
    ])]
    #[Assert\NotBlank(groups: [
        'validation:sample:create',
        'validation:sample:update',
    ])]
    private ArchaeologicalSite $site;

    #[ORM\ManyToOne(targetEntity: Type::class)]
    #[ORM\JoinColumn(name: 'type_id', nullable: false, onDelete: 'RESTRICT')]
    #[Groups([
        'sample:acl:read',
        'sample:export',
        'sample:create',
        'sample:update',
    ])]
    #[Assert\NotBlank(groups: [
        'validation:sample:create',
        'validation:sample:update',
    ])]
    private Type $type;

    #[ORM\Column(type: 'smallint')]
    #[Groups([
        'sample:acl:read',
        'sample:export',
        'sample:create',
        'sample:update',
    ])]
    #[Assert\AtLeastOneOf([
        new Assert\EqualTo(value: 0, groups: ['validation:sample:create', 'validation:sample:update']),
        new Assert\Sequentially([
            new Assert\GreaterThanOrEqual(value: 2000),
            new AppAssert\IsLessThanOrEqualToCurrentYear(),
        ],
            groups: ['validation:sample:create', 'validation:sample:update']),
    ],
        groups: ['validation:sample:create', 'validation:sample:update']
    )]
    private int $year = 0;

    #[ORM\Column(type: 'smallint')]
    #[Groups([
        'sample:acl:read',
        'sample:export',
        'sample:create',
        'sample:update',
    ])]
    #[Assert\NotBlank(groups: [
        'validation:sample:create',
        'validation:sample:update',
    ])]
    private int $number;

    #[ORM\OneToMany(targetEntity: SampleStratigraphicUnit::class, mappedBy: 'sample')]
    private Collection $sampleStratigraphicUnits;

    #[ORM\OneToMany(targetEntity: AnalysisSample::class, mappedBy: 'subject')]
    private Collection $analyses;

    #[ORM\OneToMany(targetEntity: AnalysisSampleBotany::class, mappedBy: 'subject')]
    private Collection $botanyAnalyses;

    #[ORM\OneToMany(targetEntity: AnalysisSampleMicrostratigraphy::class, mappedBy: 'subject')]
    private Collection $analysesMicrostratigraphicUnits;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Groups([
        'sample:acl:read',
        'sample:export',
        'sample:create',
        'sample:update',
    ])]
    private ?string $description;

    #[Groups(['sample:create'])]
    #[Assert\NotBlank(groups: ['validation:sample:create'])]
    private StratigraphicUnit $stratigraphicUnit;

    public function __construct()
    {
        $this->sampleStratigraphicUnits = new ArrayCollection();
        $this->analyses = new ArrayCollection();
        $this->botanyAnalyses = new ArrayCollection();
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getSite(): ArchaeologicalSite
    {
        return $this->site;
    }

    public function setSite(ArchaeologicalSite $site): Sample
    {
        $this->site = $site;

        return $this;
    }

    public function getType(): Type
    {
        return $this->type;
    }

    public function setType(Type $type): Sample
    {
        $this->type = $type;

        return $this;
    }

    public function getYear(): int
    {
        return $this->year;
    }

    public function setYear(?int $year): Sample
    {
        $this->year = $year ?? 0;

        return $this;
    }

    public function getNumber(): int
    {
        return $this->number;
    }

    public function setNumber(int $number): Sample
    {
        $this->number = $number;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): Sample
    {
        $this->description = $description ?? null;

        return $this;
    }

    public function getStratigraphicUnit(): ?StratigraphicUnit
    {
        return $this->stratigraphicUnit ?? null;
    }

    public function setStratigraphicUnit(StratigraphicUnit $stratigraphicUnit): Sample
    {
        $this->stratigraphicUnit = $stratigraphicUnit;

        return $this;
    }

    public function getAnalyses(): Collection
    {
        return $this->analyses;
    }

    public function getSampleStratigraphicUnits(): Collection
    {
        return $this->sampleStratigraphicUnits;
    }

    public function setSampleStratigraphicUnits(Collection $sampleStratigraphicUnits): Sample
    {
        $this->sampleStratigraphicUnits = $sampleStratigraphicUnits;

        return $this;
    }

    #[Groups([
        'sample:acl:read',
        'sample_stratigraphic_unit:samples:acl:read',
    ])]
    public function getCode(): string
    {
        return $this->codeView->getCode();
    }
}
