<?php

namespace App\Entity\Data\Join\Analysis;

use ApiPlatform\Metadata\ApiProperty;
use App\Entity\Data\Analysis;
use App\Entity\Data\ArchaeologicalSite;
use App\Entity\Data\Context;
use App\Entity\Vocabulary\Analysis\Type as AnalysisType;
use App\Entity\Vocabulary\Zoo\Taxonomy;
use App\Metadata\Attribute\ApiAnalysisJoinResource;
use App\Metadata\QueryParameter\ArrayQueryParameter;
use App\Metadata\QueryParameter\ExactStringQueryParameter;
use App\Metadata\QueryParameter\ExistsQueryParameter;
use App\Metadata\QueryParameter\IntegerExactQueryParameter;
use App\Metadata\QueryParameter\IntegerRangeQueryParameter;
use App\Metadata\QueryParameter\IriQueryParameter;
use App\Metadata\QueryParameter\PartialStringQueryParameter;
use App\Metadata\QueryParameter\PartialUnaccentedQueryParameter;
use App\Metadata\QueryParameter\RequestedOrderQueryParameter;
use App\Metadata\QueryParameter\UnaccentedQueryParameter;
use App\Util\EntityOneToManyRelationshipSynchronizer;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\Mapping\SequenceGenerator;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(
    name: 'analysis_contexts_zoo',
)]
#[ORM\AssociationOverrides([
    new ORM\AssociationOverride(
        name: 'analysis',
        inversedBy: 'subjectContextZoo'
    ),
])]
#[ApiAnalysisJoinResource(
    subjectClass: Context::class,
    templateParentResourceName: 'zoo',
    itemNormalizationGroups: ['context:acl:read', 'context_zoo_analysis:acl:read'],
    templateParentCategoryName: 'contexts',
    parameters: [
        'order[id]' => new RequestedOrderQueryParameter(property: 'id'),
        'order[analysis.identifier]' => new RequestedOrderQueryParameter(property: 'analysis.identifier'),
        'order[analysis.type.group]' => new RequestedOrderQueryParameter(property: 'analysis.type.group'),
        'order[analysis.type.value]' => new RequestedOrderQueryParameter(property: 'analysis.type.value'),
        // ------ analysis subresource (prefix: `analysis`)
        'analysis.createdBy.email' => new ExactStringQueryParameter(property: 'analysis.createdBy.email'),
        'analysis.createdBy.email[]' => new ArrayQueryParameter(property: 'analysis.createdBy.email'),
        'analysis.identifier' => new PartialStringQueryParameter(property: 'analysis.identifier'),
        'analysis.identifier[]' => new ArrayQueryParameter(property: 'analysis.identifier'),
        'analysis.laboratory' => new PartialStringQueryParameter(property: 'analysis.laboratory'),
        'analysis.laboratory[]' => new ArrayQueryParameter(property: 'analysis.laboratory'),
        'analysis.responsible' => new PartialStringQueryParameter(property: 'analysis.responsible'),
        'analysis.responsible[]' => new ArrayQueryParameter(property: 'analysis.responsible'),
        'analysis.status' => new IntegerExactQueryParameter(property: 'analysis.status'),
        'analysis.status[]' => new ArrayQueryParameter(property: 'analysis.status', itemsSchema: ['type' => 'integer']),
        'analysis.summary' => new PartialUnaccentedQueryParameter(property: 'analysis.summary'),
        'analysis.type' => new IriQueryParameter(property: 'analysis.type', targetClass: AnalysisType::class),
        'analysis.type[]' => new ArrayQueryParameter(property: 'analysis.type'),
        'analysis.type.code' => new ExactStringQueryParameter(property: 'analysis.type.code'),
        'analysis.type.code[]' => new ArrayQueryParameter(property: 'analysis.type.code'),
        'analysis.type.group' => new ExactStringQueryParameter(property: 'analysis.type.group'),
        'analysis.type.group[]' => new ArrayQueryParameter(property: 'analysis.type.group'),
        'analysis.year' => new IntegerRangeQueryParameter(property: 'analysis.year'),
        'analysis.year[]' => new ArrayQueryParameter(property: 'analysis.year', itemsSchema: ['type' => 'integer']),
        // ------
        'exists[analysis.laboratory]' => new ExistsQueryParameter(property: 'analysis.laboratory'),
        'exists[analysis.responsible]' => new ExistsQueryParameter(property: 'analysis.responsible'),
        'exists[analysis.summary]' => new ExistsQueryParameter(property: 'analysis.summary'),
        'exists[summary]' => new ExistsQueryParameter(property: 'summary'),
        'summary' => new UnaccentedQueryParameter(property: 'summary'),
        // ------ stratigraphicUnit subresource (prefix: `subject.contextStratigraphicUnits.stratigraphicUnit`)
        'exists[subject.contextStratigraphicUnits.stratigraphicUnit.chronologyLower]' => new ExistsQueryParameter(property: 'subject.contextStratigraphicUnits.stratigraphicUnit.chronologyLower'),
        'exists[subject.contextStratigraphicUnits.stratigraphicUnit.chronologyUpper]' => new ExistsQueryParameter(property: 'subject.contextStratigraphicUnits.stratigraphicUnit.chronologyUpper'),
        'exists[subject.contextStratigraphicUnits.stratigraphicUnit.description]' => new ExistsQueryParameter(property: 'subject.contextStratigraphicUnits.stratigraphicUnit.description'),
        'exists[subject.contextStratigraphicUnits.stratigraphicUnit.interpretation]' => new ExistsQueryParameter(property: 'subject.contextStratigraphicUnits.stratigraphicUnit.interpretation'),
        'subject.contextStratigraphicUnits.stratigraphicUnit.area' => new ExactStringQueryParameter(property: 'subject.contextStratigraphicUnits.stratigraphicUnit.area'),
        'subject.contextStratigraphicUnits.stratigraphicUnit.area[]' => new ArrayQueryParameter(property: 'subject.contextStratigraphicUnits.stratigraphicUnit.area'),
        'subject.contextStratigraphicUnits.stratigraphicUnit.building' => new ExactStringQueryParameter(property: 'subject.contextStratigraphicUnits.stratigraphicUnit.building'),
        'subject.contextStratigraphicUnits.stratigraphicUnit.building[]' => new ArrayQueryParameter(property: 'subject.contextStratigraphicUnits.stratigraphicUnit.building'),
        'subject.contextStratigraphicUnits.stratigraphicUnit.chronologyLower' => new IntegerRangeQueryParameter(property: 'subject.contextStratigraphicUnits.stratigraphicUnit.chronologyLower'),
        'subject.contextStratigraphicUnits.stratigraphicUnit.chronologyLower[]' => new ArrayQueryParameter(property: 'subject.contextStratigraphicUnits.stratigraphicUnit.chronologyLower', itemsSchema: ['type' => 'integer']),
        'subject.contextStratigraphicUnits.stratigraphicUnit.chronologyUpper' => new IntegerRangeQueryParameter(property: 'subject.contextStratigraphicUnits.stratigraphicUnit.chronologyUpper'),
        'subject.contextStratigraphicUnits.stratigraphicUnit.chronologyUpper[]' => new ArrayQueryParameter(property: 'subject.contextStratigraphicUnits.stratigraphicUnit.chronologyUpper', itemsSchema: ['type' => 'integer']),
        'subject.contextStratigraphicUnits.stratigraphicUnit.description' => new UnaccentedQueryParameter(property: 'subject.contextStratigraphicUnits.stratigraphicUnit.description'),
        'subject.contextStratigraphicUnits.stratigraphicUnit.interpretation' => new UnaccentedQueryParameter(property: 'subject.contextStratigraphicUnits.stratigraphicUnit.interpretation'),
        'subject.contextStratigraphicUnits.stratigraphicUnit.number' => new IntegerRangeQueryParameter(property: 'subject.contextStratigraphicUnits.stratigraphicUnit.number'),
        'subject.contextStratigraphicUnits.stratigraphicUnit.number[]' => new ArrayQueryParameter(property: 'subject.contextStratigraphicUnits.stratigraphicUnit.number', itemsSchema: ['type' => 'integer']),
        'subject.contextStratigraphicUnits.stratigraphicUnit.site' => new IriQueryParameter(property: 'subject.contextStratigraphicUnits.stratigraphicUnit.site', targetClass: ArchaeologicalSite::class),
        'subject.contextStratigraphicUnits.stratigraphicUnit.site[]' => new ArrayQueryParameter(property: 'subject.contextStratigraphicUnits.stratigraphicUnit.site'),
        'subject.contextStratigraphicUnits.stratigraphicUnit.year' => new IntegerRangeQueryParameter(property: 'subject.contextStratigraphicUnits.stratigraphicUnit.year'),
        'subject.contextStratigraphicUnits.stratigraphicUnit.year[]' => new ArrayQueryParameter(property: 'subject.contextStratigraphicUnits.stratigraphicUnit.year', itemsSchema: ['type' => 'integer']),
        // ------
        'order[subject.site.code]' => new RequestedOrderQueryParameter(property: 'subject.site.code'),
        'order[subject.name]' => new RequestedOrderQueryParameter(property: 'subject.name'),
        'subject.site' => new IriQueryParameter(property: 'subject.site', targetClass: ArchaeologicalSite::class),
        'subject.site[]' => new ArrayQueryParameter(property: 'subject.site'),
        'subject.type' => new ExactStringQueryParameter(property: 'subject.type'),
        'subject.type[]' => new ArrayQueryParameter(property: 'subject.type'),
        'taxonomies.taxonomy' => new IriQueryParameter(property: 'taxonomies.taxonomy', targetClass: Taxonomy::class),
        'taxonomies.taxonomy[]' => new ArrayQueryParameter(property: 'taxonomies.taxonomy'),
        'taxonomies.taxonomy.family' => new ExactStringQueryParameter(property: 'taxonomies.taxonomy.family'),
        'taxonomies.taxonomy.family[]' => new ArrayQueryParameter(property: 'taxonomies.taxonomy.family'),
        'taxonomies.taxonomy.class' => new ExactStringQueryParameter(property: 'taxonomies.taxonomy.class'),
        'taxonomies.taxonomy.class[]' => new ArrayQueryParameter(property: 'taxonomies.taxonomy.class'),
        'taxonomies.taxonomy.englishName' => new PartialStringQueryParameter(property: 'taxonomies.taxonomy.englishName'),
        'exists[subject.description]' => new ExistsQueryParameter(property: 'subject.description'),
        'exists[taxonomies]' => new ExistsQueryParameter(property: 'taxonomies'),
        'exists[taxonomies.taxonomy.family]' => new ExistsQueryParameter(property: 'taxonomies.taxonomy.family'),
        'subject.name' => new UnaccentedQueryParameter(property: 'subject.name'),
        'subject.description' => new UnaccentedQueryParameter(property: 'subject.description'),
        'taxonomies.taxonomy.spanishName' => new UnaccentedQueryParameter(property: 'taxonomies.taxonomy.spanishName'),
    ],
)]
class AnalysisContextZoo extends BaseAnalysisJoin
{
    #[ORM\Id,
        ORM\GeneratedValue(strategy: 'SEQUENCE'),
        ORM\Column(type: 'bigint', unique: true)]
    #[SequenceGenerator(sequenceName: 'analysis_join_id_seq')]
    #[ApiProperty(required: true)]
    protected int $id;

    #[ORM\ManyToOne(targetEntity: Context::class, inversedBy: 'zooAnalyses')]
    #[ORM\JoinColumn(name: 'subject_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    #[Groups([
        'analysis_join:acl:read',
        'analysis_join:create',
        'context_zoo_analysis:acl:read',
        'context_zoo_analysis:export',
    ])]
    #[Assert\NotBlank(groups: ['validation:analysis_join:create'])]
    private ?Context $subject = null;

    /** @var Collection<AnalysisContextZooTaxonomy> */
    #[ORM\OneToMany(
        targetEntity: AnalysisContextZooTaxonomy::class,
        mappedBy: 'analysis',
        cascade: ['persist', 'remove'],
        orphanRemoval: true,
    )]
    #[Groups([
        'analysis_join:acl:read',
        'analysis_join:create',
        'analysis_join:update',
        'context_zoo_analysis:acl:read',
    ])]
    private Collection $taxonomies;

    private EntityOneToManyRelationshipSynchronizer $taxonomiesSynchronizer;

    public function __construct()
    {
        $this->taxonomies = new ArrayCollection();
    }

    public function getSubject(): ?Context
    {
        return $this->subject;
    }

    public function setSubject(?Context $subject): self
    {
        $this->subject = $subject;

        return $this;
    }

    public function getTaxonomies(): Collection
    {
        return $this->taxonomies->map(function (/* @var AnalysisContextZooTaxonomy $item */ $item) {
            return $item->getTaxonomy();
        });
    }

    private function getTaxonomiesSynchronizer(): EntityOneToManyRelationshipSynchronizer
    {
        if (!isset($this->taxonomiesSynchronizer)) {
            $this->taxonomiesSynchronizer = new EntityOneToManyRelationshipSynchronizer(
                $this->taxonomies,
                AnalysisContextZooTaxonomy::class,
                'analysis',
                'taxonomy',
            );
        }

        return $this->taxonomiesSynchronizer;
    }

    public function setTaxonomies(array|Collection $culturalContexts): AnalysisContextZoo
    {
        if ($culturalContexts instanceof Collection) {
            $this->taxonomies = $culturalContexts;

            return $this;
        }

        $this->getTaxonomiesSynchronizer()->synchronize($culturalContexts, $this);

        return $this;
    }

    public static function getPermittedAnalysisTypes(): array
    {
        return array_keys(
            array_filter(
                Analysis::TYPES,
                fn ($type) => in_array($type, [Analysis::TYPE_ZOO]),
                ARRAY_FILTER_USE_KEY
            )
        );
    }
}
