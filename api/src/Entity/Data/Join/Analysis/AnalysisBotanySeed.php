<?php

namespace App\Entity\Data\Join\Analysis;

use ApiPlatform\Metadata\ApiProperty;
use App\Entity\Data\Analysis;
use App\Entity\Data\ArchaeologicalSite;
use App\Entity\Data\Botany\Seed;
use App\Entity\Data\Join\Analysis\AbsDating\AbsDatingAnalysisBotanySeed;
use App\Entity\Data\Join\Analysis\AbsDating\AbsDatingAnalysisJoin;
use App\Entity\Vocabulary\Analysis\Type as AnalysisType;
use App\Entity\Vocabulary\Botany\Element;
use App\Entity\Vocabulary\Botany\ElementPart;
use App\Entity\Vocabulary\Botany\Taxonomy;
use App\Metadata\Attribute\ApiAnalysisJoinResource;
use App\Metadata\QueryParameter\ArrayQueryParameter;
use App\Metadata\QueryParameter\BooleanQueryParameter;
use App\Metadata\QueryParameter\ExactStringQueryParameter;
use App\Metadata\QueryParameter\ExistsQueryParameter;
use App\Metadata\QueryParameter\GrantedParentAnalysisSubjectQueryParameter;
use App\Metadata\QueryParameter\IntegerExactQueryParameter;
use App\Metadata\QueryParameter\IntegerRangeQueryParameter;
use App\Metadata\QueryParameter\IriQueryParameter;
use App\Metadata\QueryParameter\PartialStringQueryParameter;
use App\Metadata\QueryParameter\PartialUnaccentedQueryParameter;
use App\Metadata\QueryParameter\RequestedOrderQueryParameter;
use App\Metadata\QueryParameter\UnaccentedQueryParameter;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\Mapping\SequenceGenerator;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(
    name: 'analysis_botany_seeds',
)]
#[ORM\AssociationOverrides([
    new ORM\AssociationOverride(
        name: 'analysis',
        inversedBy: 'subjectBotanySeeds'
    ),
])]
#[ApiAnalysisJoinResource(
    subjectClass: Seed::class,
    templateParentResourceName: 'botany/seeds',
    itemNormalizationGroups: ['botany_seed:acl:read', 'botany_seed_analysis:acl:read'],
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
        'exists[subject.notes]' => new ExistsQueryParameter(property: 'subject.notes'),
        'summary' => new UnaccentedQueryParameter(property: 'summary'),
        'subject.notes' => new UnaccentedQueryParameter(property: 'subject.notes'),
        // ------ stratigraphicUnit subresource (prefix: `subject.stratigraphicUnit`)
        'exists[subject.stratigraphicUnit.chronologyLower]' => new ExistsQueryParameter(property: 'subject.stratigraphicUnit.chronologyLower'),
        'exists[subject.stratigraphicUnit.chronologyUpper]' => new ExistsQueryParameter(property: 'subject.stratigraphicUnit.chronologyUpper'),
        'exists[subject.stratigraphicUnit.description]' => new ExistsQueryParameter(property: 'subject.stratigraphicUnit.description'),
        'exists[subject.stratigraphicUnit.interpretation]' => new ExistsQueryParameter(property: 'subject.stratigraphicUnit.interpretation'),
        'subject.stratigraphicUnit.area' => new ExactStringQueryParameter(property: 'subject.stratigraphicUnit.area'),
        'subject.stratigraphicUnit.area[]' => new ArrayQueryParameter(property: 'subject.stratigraphicUnit.area'),
        'subject.stratigraphicUnit.building' => new ExactStringQueryParameter(property: 'subject.stratigraphicUnit.building'),
        'subject.stratigraphicUnit.building[]' => new ArrayQueryParameter(property: 'subject.stratigraphicUnit.building'),
        'subject.stratigraphicUnit.chronologyLower' => new IntegerRangeQueryParameter(property: 'subject.stratigraphicUnit.chronologyLower'),
        'subject.stratigraphicUnit.chronologyLower[]' => new ArrayQueryParameter(property: 'subject.stratigraphicUnit.chronologyLower', itemsSchema: ['type' => 'integer']),
        'subject.stratigraphicUnit.chronologyUpper' => new IntegerRangeQueryParameter(property: 'subject.stratigraphicUnit.chronologyUpper'),
        'subject.stratigraphicUnit.chronologyUpper[]' => new ArrayQueryParameter(property: 'subject.stratigraphicUnit.chronologyUpper', itemsSchema: ['type' => 'integer']),
        'subject.stratigraphicUnit.description' => new UnaccentedQueryParameter(property: 'subject.stratigraphicUnit.description'),
        'subject.stratigraphicUnit.interpretation' => new UnaccentedQueryParameter(property: 'subject.stratigraphicUnit.interpretation'),
        'subject.stratigraphicUnit.number' => new IntegerRangeQueryParameter(property: 'subject.stratigraphicUnit.number'),
        'subject.stratigraphicUnit.number[]' => new ArrayQueryParameter(property: 'subject.stratigraphicUnit.number', itemsSchema: ['type' => 'integer']),
        'subject.stratigraphicUnit.site' => new IriQueryParameter(property: 'subject.stratigraphicUnit.site', targetClass: ArchaeologicalSite::class),
        'subject.stratigraphicUnit.site[]' => new ArrayQueryParameter(property: 'subject.stratigraphicUnit.site'),
        'subject.stratigraphicUnit.year' => new IntegerRangeQueryParameter(property: 'subject.stratigraphicUnit.year'),
        'subject.stratigraphicUnit.year[]' => new ArrayQueryParameter(property: 'subject.stratigraphicUnit.year', itemsSchema: ['type' => 'integer']),
        // ------
        'subject.element' => new IriQueryParameter(property: 'subject.element', targetClass: Element::class),
        'subject.element[]' => new ArrayQueryParameter(property: 'subject.element'),
        'subject.part' => new IriQueryParameter(property: 'subject.part', targetClass: ElementPart::class),
        'subject.part[]' => new ArrayQueryParameter(property: 'subject.part'),
        'subject.taxonomy' => new IriQueryParameter(property: 'subject.taxonomy', targetClass: Taxonomy::class),
        'subject.taxonomy[]' => new ArrayQueryParameter(property: 'subject.taxonomy'),
        'subject.taxonomy.flat.classId' => new IntegerExactQueryParameter(property: 'subject.taxonomy.flat.classId'),
        'subject.taxonomy.flat.classId[]' => new ArrayQueryParameter(property: 'subject.taxonomy.flat.classId', itemsSchema: ['type' => 'integer']),
        'subject.taxonomy.flat.familyId' => new IntegerExactQueryParameter(property: 'subject.taxonomy.flat.familyId'),
        'subject.taxonomy.flat.familyId[]' => new ArrayQueryParameter(property: 'subject.taxonomy.flat.familyId', itemsSchema: ['type' => 'integer']),
        'subject.taxonomy.flat.genusId' => new IntegerExactQueryParameter(property: 'subject.taxonomy.flat.genusId'),
        'subject.taxonomy.flat.genusId[]' => new ArrayQueryParameter(property: 'subject.taxonomy.flat.genusId', itemsSchema: ['type' => 'integer']),
        'subject.cf' => new BooleanQueryParameter(property: 'subject.cf'),
        'subject.sp' => new BooleanQueryParameter(property: 'subject.sp'),
        'subject.type' => new BooleanQueryParameter(property: 'subject.type'),
        'granted' => new GrantedParentAnalysisSubjectQueryParameter(),
    ],
)]
class AnalysisBotanySeed extends BaseAnalysisJoin
{
    #[ORM\Id,
        ORM\GeneratedValue(strategy: 'SEQUENCE'),
        ORM\Column(type: 'bigint', unique: true)]
    #[SequenceGenerator(sequenceName: 'analysis_join_id_seq')]
    #[Groups([
        'analysis_join:acl:read',
        'botany_seed_analysis:acl:read',
        'botany_seed_analysis:export',
    ])]
    #[ApiProperty(required: true)]
    protected int $id;

    #[ORM\ManyToOne(targetEntity: Seed::class, inversedBy: 'analyses')]
    #[ORM\JoinColumn(name: 'subject_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    #[Groups([
        'botany_seed_analysis:acl:read',
        'botany_seed_analysis:export',
        'analysis_join:acl:read',
        'analysis_join:create',
    ])]
    #[Assert\NotBlank(groups: [
        'validation:analysis_join:create',
    ])]
    private Seed $subject;

    #[ORM\OneToOne(
        targetEntity: AbsDatingAnalysisBotanySeed::class,
        mappedBy: 'analysis',
        cascade: ['persist', 'remove'],
        orphanRemoval: true
    )]
    #[Groups([
        'botany_seed_analysis:acl:read',
        'botany_seed_analysis:export',
        'analysis_join:acl:read',
        'analysis_join:create',
        'analysis_join:update',
    ])]
    private ?AbsDatingAnalysisJoin $absDatingAnalysis;

    public function getSubject(): ?Seed
    {
        return $this->subject;
    }

    public function setSubject(?Seed $subject): self
    {
        $this->subject = $subject;

        return $this;
    }

    public function getAbsDatingAnalysis(): ?AbsDatingAnalysisJoin
    {
        return $this->absDatingAnalysis;
    }

    public function setAbsDatingAnalysis(?AbsDatingAnalysisJoin $absDatingAnalysis): self
    {
        $this->absDatingAnalysis = $absDatingAnalysis;
        $absDatingAnalysis?->setAnalysis($this);

        return $this;
    }

    public static function getPermittedAnalysisTypes(): array
    {
        return array_keys(
            array_filter(
                Analysis::TYPES,
                fn ($type) => in_array(
                    $type['group'],
                    [
                        Analysis::GROUP_ABS_DATING,
                        Analysis::GROUP_MICROSCOPE,
                        Analysis::GROUP_MATERIAL_ANALYSIS,
                    ]
                )
            )
        );
    }
}
