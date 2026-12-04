<?php

namespace App\Entity\Data;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\QueryParameter;
use App\Entity\Auth\User;
use App\Entity\Data\Join\Analysis\AnalysisBotanyCharcoal;
use App\Entity\Data\Join\Analysis\AnalysisBotanySeed;
use App\Entity\Data\Join\Analysis\AnalysisContextBotany;
use App\Entity\Data\Join\Analysis\AnalysisContextZoo;
use App\Entity\Data\Join\Analysis\AnalysisIndividual;
use App\Entity\Data\Join\Analysis\AnalysisPottery;
use App\Entity\Data\Join\Analysis\AnalysisSample;
use App\Entity\Data\Join\Analysis\AnalysisSampleBotany;
use App\Entity\Data\Join\Analysis\AnalysisSampleMicrostratigraphy;
use App\Entity\Data\Join\Analysis\AnalysisSedimentCoreDepth;
use App\Entity\Data\Join\Analysis\AnalysisSedimentCoreDepthBotany;
use App\Entity\Data\Join\Analysis\AnalysisSiteAnthropology;
use App\Entity\Data\Join\Analysis\AnalysisZooBone;
use App\Entity\Data\Join\Analysis\AnalysisZooTooth;
use App\Entity\Data\Join\MediaObject\MediaObjectAnalysis;
use App\Entity\Data\View\Code\AnalysisCodeView;
use App\Entity\Vocabulary\Analysis\Type;
use App\Entity\Vocabulary\MediaObject\Type as MediaObjectType;
use App\Metadata\QueryParameter\ArrayQueryParameter;
use App\Metadata\QueryParameter\BooleanQueryParameter;
use App\Metadata\QueryParameter\DateTimeRangeQueryParameter;
use App\Metadata\QueryParameter\ExactStringQueryParameter;
use App\Metadata\QueryParameter\ExistsQueryParameter;
use App\Metadata\QueryParameter\GrantedAnalysisQueryParameter;
use App\Metadata\QueryParameter\IntegerExactQueryParameter;
use App\Metadata\QueryParameter\IntegerRangeQueryParameter;
use App\Metadata\QueryParameter\IriQueryParameter;
use App\Metadata\QueryParameter\PartialStringQueryParameter;
use App\Metadata\QueryParameter\RequestedOrderQueryParameter;
use App\Metadata\QueryParameter\UnaccentedQueryParameter;
use App\Repository\AnalysisRepository;
use App\State\AnalysisPostProcessor;
use App\Validator as AppAssert;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: AnalysisRepository::class)]
#[ORM\Table(
    name: 'analyses',
)]
#[ORM\UniqueConstraint(fields: ['type', 'year', 'identifier'])]
#[ORM\HasLifecycleCallbacks]
#[AppAssert\NotReferenced(self::class, message: 'Cannot delete the analysis because it is referenced by: {{ classes }}.', groups: ['validation:analysis:delete'])]
#[ApiResource(
    operations: [
        new Get(
            uriTemplate: '/analyses/{id}',
            requirements: ['id' => '\d+'],
        ),
        new GetCollection(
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
                'createdBy.email' => new ExactStringQueryParameter(property: 'createdBy.email'),
                'createdBy.email[]' => new ArrayQueryParameter(property: 'createdBy.email'),
                'identifier' => new PartialStringQueryParameter(property: 'identifier'),
                'laboratory' => new PartialStringQueryParameter(property: 'laboratory'),
                'responsible' => new PartialStringQueryParameter(property: 'responsible'),
                'status' => new IntegerExactQueryParameter(property: 'status'),
                'status[]' => new ArrayQueryParameter(property: 'status', itemsSchema: ['type' => 'integer']),
                'type' => new IriQueryParameter(property: 'type', targetClass: Type::class),
                'type[]' => new ArrayQueryParameter(property: 'type'),
                'type.code' => new ExactStringQueryParameter(property: 'type.code'),
                'type.code[]' => new ArrayQueryParameter(property: 'type.code'),
                'type.group' => new ExactStringQueryParameter(property: 'type.group'),
                'type.group[]' => new ArrayQueryParameter(property: 'type.group'),
                'year' => new IntegerRangeQueryParameter(property: 'year'),
                'year[]' => new ArrayQueryParameter(property: 'year', itemsSchema: ['type' => 'integer']),
                'summary' => new UnaccentedQueryParameter(property: 'summary'),
                'exists[laboratory]' => new ExistsQueryParameter(property: 'laboratory'),
                'exists[responsible]' => new ExistsQueryParameter(property: 'responsible'),
                'exists[summary]' => new ExistsQueryParameter(property: 'summary'),
                'exists[mediaObjects]' => new ExistsQueryParameter(property: 'mediaObjects'),
                'granted' => new GrantedAnalysisQueryParameter(),
                'order[codeView.code]' => new RequestedOrderQueryParameter(property: 'codeView.code'),
                'order[createdBy.email]' => new RequestedOrderQueryParameter(property: 'createdBy.email'),
                'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
                'order[identifier]' => new RequestedOrderQueryParameter(property: 'identifier'),
                'order[laboratory]' => new RequestedOrderQueryParameter(property: 'laboratory'),
                'order[responsible]' => new RequestedOrderQueryParameter(property: 'responsible'),
                'order[status]' => new RequestedOrderQueryParameter(property: 'status'),
                'order[summary]' => new RequestedOrderQueryParameter(property: 'summary'),
                'order[type.value]' => new RequestedOrderQueryParameter(property: 'type.value'),
                'order[year]' => new RequestedOrderQueryParameter(property: 'year'),
                'search' => new QueryParameter(
                    filter: 'app.filter.analysis_code_search',
                    property: 'codeView.code',
                ),
            ]
        ),
        new Delete(
            security: 'is_granted("delete", object)',
            validationContext: ['groups' => ['validation:analysis:delete']],
            validate: true,
        ),
        new Patch(
            security: 'is_granted("update", object)',
        ),
        new Post(
            securityPostDenormalize: 'is_granted("create", object)',
            validationContext: ['groups' => ['validation:analysis:create']],
            processor: AnalysisPostProcessor::class
        ),
    ],
    routePrefix: 'data',
    normalizationContext: ['groups' => ['analysis:acl:read']],
    denormalizationContext: ['groups' => ['analysis:create']],
    order: ['id' => 'DESC'],
)]
#[UniqueEntity(
    fields: ['type', 'year', 'identifier'],
    message: 'Duplicate [type, year, identifier] combination.',
    groups: ['validation:analysis:create']
)]
class Analysis
{
    public const string GROUP_ABS_DATING = 'absolute dating';
    public const string GROUP_ASSEMBLAGE = 'assemblage';
    public const string GROUP_MATERIAL_ANALYSIS = 'material analysis';
    public const string GROUP_MICROMORPHOLOGY = 'micromorphology';
    public const string GROUP_MICROSCOPE = 'microscope';

    public const string TYPE_C14 = 'C14';
    public const string TYPE_THL = 'THL';
    public const string TYPE_OSL = 'OSL';
    public const string TYPE_ANTX = 'ANTX';
    public const string TYPE_ANTH = 'ANTH';
    public const string TYPE_CARP = 'CARP';
    public const string TYPE_ZOO = 'ZOO';
    public const string TYPE_ADNA = 'ADNA';
    public const string TYPE_ISO = 'ISO';
    public const string TYPE_ORA = 'ORA';
    public const string TYPE_XRF = 'XRF';
    public const string TYPE_XRD = 'XRD';
    public const string TYPE_THS = 'THS';
    public const string TYPE_OPT = 'OPT';
    public const string TYPE_SEM = 'SEM';
    public const string TYPE_GEO = 'GEO';
    public const string TYPE_POL = 'POL';
    public const string TYPE_SDNA = 'SDNA';
    public const string TYPE_PHY = 'PHY';

    public const array TYPES = [
        // Generated from fixtures: fixtures/vocabulary.analysis_type.yml
        self::TYPE_C14 => [
            'group' => self::GROUP_ABS_DATING,
            'value' => 'C14',
        ],
        self::TYPE_THL => [
            'group' => self::GROUP_ABS_DATING,
            'value' => 'thermoluminescence',
        ],
        self::TYPE_OSL => [
            'group' => self::GROUP_ABS_DATING,
            'value' => 'optical simulated luminescence',
        ],
        self::TYPE_ANTX => [
            'group' => self::GROUP_ASSEMBLAGE,
            'value' => 'anthracology',
        ],
        self::TYPE_ANTH => [
            'group' => self::GROUP_ASSEMBLAGE,
            'value' => 'anthropology',
        ],
        self::TYPE_CARP => [
            'group' => self::GROUP_ASSEMBLAGE,
            'value' => 'carpology',
        ],
        self::TYPE_ZOO => [
            'group' => self::GROUP_ASSEMBLAGE,
            'value' => 'zooarchaeology',
        ],
        self::TYPE_ADNA => [
            'group' => self::GROUP_MATERIAL_ANALYSIS,
            'value' => 'aDNA',
        ],
        self::TYPE_ISO => [
            'group' => self::GROUP_MATERIAL_ANALYSIS,
            'value' => 'isotopes',
        ],
        self::TYPE_ORA => [
            'group' => self::GROUP_MATERIAL_ANALYSIS,
            'value' => 'ORA',
        ],
        self::TYPE_XRF => [
            'group' => self::GROUP_MATERIAL_ANALYSIS,
            'value' => 'XRF',
        ],
        self::TYPE_XRD => [
            'group' => self::GROUP_MATERIAL_ANALYSIS,
            'value' => 'XRD',
        ],
        self::TYPE_THS => [
            'group' => self::GROUP_MICROMORPHOLOGY,
            'value' => 'thin section',
        ],
        self::TYPE_OPT => [
            'group' => self::GROUP_MICROSCOPE,
            'value' => 'optical',
        ],
        self::TYPE_SEM => [
            'group' => self::GROUP_MICROSCOPE,
            'value' => 'SEM',
        ],
        self::TYPE_GEO => [
            'group' => self::GROUP_MATERIAL_ANALYSIS,
            'value' => 'geochemistry',
        ],
        self::TYPE_POL => [
            'group' => self::GROUP_ASSEMBLAGE,
            'value' => 'pollen',
        ],
        self::TYPE_SDNA => [
            'group' => self::GROUP_ASSEMBLAGE,
            'value' => 'sedimentary DNA',
        ],
        self::TYPE_PHY => [
            'group' => self::GROUP_ASSEMBLAGE,
            'value' => 'phytoliths',
        ],
    ];

    #[ORM\OneToOne(
        targetEntity: AnalysisCodeView::class,
        mappedBy: 'analysis',
    )]
    private ?AnalysisCodeView $codeView = null;
    #[ORM\Id,
        ORM\GeneratedValue(strategy: 'SEQUENCE'),
        ORM\Column(type: 'bigint', unique: true)]
    #[Groups([
        'analysis:acl:read',
        'analysis:export',
    ])]
    #[ApiProperty(required: true)]
    private int $id;

    #[ORM\Column(type: 'string')]
    #[Groups([
        'abs_dating_analysis:read',
        'analysis:acl:read',
        'analysis:create',
        'analysis:export',
    ])]
    #[Assert\NotBlank(groups: [
        'validation:analysis:create',
    ])]
    #[ApiProperty(required: true)]
    private string $identifier;

    #[ORM\Column(type: 'smallint')]
    #[Groups([
        'abs_dating_analysis:read',
        'analysis:acl:read',
        'analysis:create',
        'analysis:export',
    ])]
    #[ApiProperty(required: true)]
    private int $status = 0;

    #[ORM\ManyToOne(targetEntity: Type::class)]
    #[ORM\JoinColumn(name: 'analysis_type_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    #[Groups([
        'abs_dating_analysis:read',
        'analysis:acl:read',
        'analysis:create',
        'analysis:export',
    ])]
    #[Assert\NotBlank(groups: [
        'validation:analysis:create',
    ])]
    #[ApiProperty(required: true)]
    private Type $type;

    #[ORM\Column(type: 'string', nullable: true)]
    #[Groups([
        'abs_dating_analysis:read',
        'analysis:acl:read',
        'analysis:create',
        'analysis:export',
    ])]
    private ?string $responsible;

    #[ORM\Column(type: 'smallint')]
    #[Assert\NotBlank(groups: [
        'validation:analysis:create',
    ])]
    #[Assert\Sequentially([
        new Assert\GreaterThanOrEqual(value: 2000),
        new AppAssert\IsLessThanOrEqualToCurrentYear(),
    ],
        groups: ['validation:analysis:create'])]
    #[Groups([
        'abs_dating_analysis:read',
        'analysis:acl:read',
        'analysis:export',
        'analysis:create',
    ])]
    #[ApiProperty(required: true)]
    private int $year;

    #[ORM\Column(type: 'string', nullable: true)]
    #[Groups([
        'abs_dating_analysis:read',
        'analysis:acl:read',
        'analysis:export',
        'analysis:create',
    ])]
    private ?string $laboratory;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Groups([
        'analysis:acl:read',
        'analysis:create',
        'analysis:export',
    ])]
    private ?string $summary = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'created_by_id', referencedColumnName: 'id', onDelete: 'RESTRICT')]
    #[Groups([
        'analysis:acl:read',
    ])]
    private ?User $createdBy = null;

    #[ORM\OneToMany(targetEntity: MediaObjectAnalysis::class, mappedBy: 'item', orphanRemoval: true)]
    private Collection $mediaObjects;

    #[ORM\OneToMany(targetEntity: AnalysisBotanyCharcoal::class, mappedBy: 'analysis')]
    private Collection $subjectBotanyCharcoals;

    #[ORM\OneToMany(targetEntity: AnalysisBotanySeed::class, mappedBy: 'analysis')]
    private Collection $subjectBotanySeeds;

    #[ORM\OneToMany(targetEntity: AnalysisContextBotany::class, mappedBy: 'analysis')]
    private Collection $subjectContextBotany;

    #[ORM\OneToMany(targetEntity: AnalysisContextZoo::class, mappedBy: 'analysis')]
    private Collection $subjectContextZoo;

    #[ORM\OneToMany(targetEntity: AnalysisIndividual::class, mappedBy: 'analysis')]
    private Collection $subjectIndividuals;

    #[ORM\OneToMany(targetEntity: AnalysisPottery::class, mappedBy: 'analysis')]
    private Collection $subjectPottery;

    #[ORM\OneToMany(targetEntity: AnalysisSample::class, mappedBy: 'analysis')]
    private Collection $subjectSamples;

    #[ORM\OneToMany(targetEntity: AnalysisSampleBotany::class, mappedBy: 'analysis')]
    private Collection $subjectSampleBotany;

    #[ORM\OneToMany(targetEntity: AnalysisSampleMicrostratigraphy::class, mappedBy: 'analysis')]
    private Collection $subjectSampleMicrostratigraphy;

    #[ORM\OneToMany(targetEntity: AnalysisSedimentCoreDepth::class, mappedBy: 'analysis')]
    private Collection $subjectSedimentCoreDepths;

    #[ORM\OneToMany(targetEntity: AnalysisSedimentCoreDepthBotany::class, mappedBy: 'analysis')]
    private Collection $subjectSedimentCoreDepthBotany;

    #[ORM\OneToMany(targetEntity: AnalysisSiteAnthropology::class, mappedBy: 'analysis')]
    private Collection $subjectSiteAnthropology;

    #[ORM\OneToMany(targetEntity: AnalysisZooBone::class, mappedBy: 'analysis')]
    private Collection $subjectZooBones;

    #[ORM\OneToMany(targetEntity: AnalysisZooTooth::class, mappedBy: 'analysis')]
    private Collection $subjectZooTeeth;

    public function __construct()
    {
        $this->mediaObjects = new ArrayCollection();
        $this->subjectBotanyCharcoals = new ArrayCollection();
        $this->subjectBotanySeeds = new ArrayCollection();
        $this->subjectContextBotany = new ArrayCollection();
        $this->subjectContextZoo = new ArrayCollection();
        $this->subjectIndividuals = new ArrayCollection();
        $this->subjectPottery = new ArrayCollection();
        $this->subjectSamples = new ArrayCollection();
        $this->subjectSampleBotany = new ArrayCollection();
        $this->subjectSampleMicrostratigraphy = new ArrayCollection();
        $this->subjectSedimentCoreDepths = new ArrayCollection();
        $this->subjectSedimentCoreDepthBotany = new ArrayCollection();
        $this->subjectSiteAnthropology = new ArrayCollection();
        $this->subjectZooBones = new ArrayCollection();
        $this->subjectZooTeeth = new ArrayCollection();
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function setId(int $id): Analysis
    {
        $this->id = $id;

        return $this;
    }

    public function getStatus(): int
    {
        return $this->status;
    }

    public function setStatus(int $status): Analysis
    {
        $this->status = $status;

        return $this;
    }

    public function getType(): Type
    {
        return $this->type;
    }

    public function setType(Type $type): Analysis
    {
        $this->type = $type;

        return $this;
    }

    public function getResponsible(): ?string
    {
        return $this->responsible;
    }

    /**
     * @return Collection<int, AnalysisSedimentCoreDepthBotany>
     */
    public function getSubjectSedimentCoreDepthBotany(): Collection
    {
        return $this->subjectSedimentCoreDepthBotany;
    }

    public function setResponsible(?string $responsible): Analysis
    {
        $this->responsible = $responsible ?? null;

        return $this;
    }

    public function getSummary(): ?string
    {
        return $this->summary;
    }

    public function setSummary(?string $summary): Analysis
    {
        $this->summary = $summary ?? null;

        return $this;
    }

    public function getMediaObjects(): Collection
    {
        return $this->mediaObjects;
    }

    public function setMediaObjects(Collection $mediaObjects): Analysis
    {
        $this->mediaObjects = $mediaObjects;

        return $this;
    }

    public function getSubjectBotanyCharcoals(): Collection
    {
        return $this->subjectBotanyCharcoals;
    }

    public function getSubjectBotanySeeds(): Collection
    {
        return $this->subjectBotanySeeds;
    }

    public function getSubjectContextBotany(): Collection
    {
        return $this->subjectContextBotany;
    }

    public function getSubjectContextZoo(): Collection
    {
        return $this->subjectContextZoo;
    }

    public function getSubjectIndividuals(): Collection
    {
        return $this->subjectIndividuals;
    }

    public function getSubjectPottery(): Collection
    {
        return $this->subjectPottery;
    }

    public function getSubjectSamples(): Collection
    {
        return $this->subjectSamples;
    }

    public function getSubjectSampleBotany(): Collection
    {
        return $this->subjectSampleBotany;
    }

    public function getSubjectSampleMicrostratigraphy(): Collection
    {
        return $this->subjectSampleMicrostratigraphy;
    }

    public function getSubjectSedimentCoreDepths(): Collection
    {
        return $this->subjectSedimentCoreDepths;
    }

    public function getSubjectSiteAnthropology(): Collection
    {
        return $this->subjectSiteAnthropology;
    }

    public function getSubjectZooBones(): Collection
    {
        return $this->subjectZooBones;
    }

    public function getSubjectZooTeeth(): Collection
    {
        return $this->subjectZooTeeth;
    }

    public function getIdentifier(): string
    {
        return $this->identifier;
    }

    public function setIdentifier(string $identifier): Analysis
    {
        $this->identifier = $identifier;

        return $this;
    }

    public function getYear(): int
    {
        return $this->year;
    }

    public function setYear(int $year): Analysis
    {
        $this->year = $year;

        return $this;
    }

    public function getLaboratory(): ?string
    {
        return $this->laboratory;
    }

    public function setLaboratory(?string $laboratory): Analysis
    {
        $this->laboratory = $laboratory ?? null;

        return $this;
    }

    public function getCreatedBy(): ?User
    {
        return $this->createdBy;
    }

    public function setCreatedBy(?User $createdBy): Analysis
    {
        $this->createdBy = $createdBy;

        return $this;
    }

    #[Groups([
        'abs_dating_analysis:read',
        'analysis:acl:read',
        'analysis:export',
    ])]
    #[ApiProperty(required: true)]
    public function getCode(): string
    {
        return $this->codeView->getCode();
    }
}
