<?php

namespace App\Entity\Data\Join\Analysis;

use ApiPlatform\Metadata\ApiProperty;
use App\Entity\Data\Analysis;
use App\Entity\Data\ArchaeologicalSite;
use App\Entity\Data\Join\Analysis\AbsDating\AbsDatingAnalysisJoin;
use App\Entity\Data\Join\Analysis\AbsDating\AbsDatingAnalysisZooBone;
use App\Entity\Data\StratigraphicUnit;
use App\Entity\Data\Zoo\Bone;
use App\Entity\Vocabulary\Analysis\Type as AnalysisType;
use App\Entity\Vocabulary\Zoo\Bone as VocabularyBone;
use App\Entity\Vocabulary\Zoo\BonePart;
use App\Entity\Vocabulary\Zoo\BoneSide;
use App\Entity\Vocabulary\Zoo\Taxonomy;
use App\Metadata\Attribute\ApiAnalysisJoinResource;
use App\Metadata\QueryParameter\ArrayQueryParameter;
use App\Metadata\QueryParameter\BitmapQueryParameter;
use App\Metadata\QueryParameter\ExactStringQueryParameter;
use App\Metadata\QueryParameter\ExistsQueryParameter;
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
    name: 'analysis_zoo_bones',
)]
#[ORM\AssociationOverrides([
    new ORM\AssociationOverride(
        name: 'analysis',
        inversedBy: 'subjectZooBones'
    ),
])]
#[ApiAnalysisJoinResource(
    subjectClass: Bone::class,
    templateParentResourceName: 'zoo/bones',
    itemNormalizationGroups: ['zoo_bone:acl:read', 'zoo_bone_analysis:acl:read'],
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
        'subject.stratigraphicUnit' => new IriQueryParameter(property: 'subject.stratigraphicUnit', targetClass: StratigraphicUnit::class),
        'subject.stratigraphicUnit[]' => new ArrayQueryParameter(property: 'subject.stratigraphicUnit'),
        'subject.element' => new IriQueryParameter(property: 'subject.element', targetClass: VocabularyBone::class),
        'subject.element[]' => new ArrayQueryParameter(property: 'subject.element'),
        'subject.part' => new IriQueryParameter(property: 'subject.part', targetClass: BonePart::class),
        'subject.part[]' => new ArrayQueryParameter(property: 'subject.part'),
        'subject.side' => new IriQueryParameter(property: 'subject.side', targetClass: BoneSide::class),
        'subject.side[]' => new ArrayQueryParameter(property: 'subject.side'),
        'subject.taxonomy' => new IriQueryParameter(property: 'subject.taxonomy', targetClass: Taxonomy::class),
        'subject.taxonomy[]' => new ArrayQueryParameter(property: 'subject.taxonomy'),
        'subject.taxonomy.class' => new ExactStringQueryParameter(property: 'subject.taxonomy.class'),
        'subject.taxonomy.class[]' => new ArrayQueryParameter(property: 'subject.taxonomy.class'),
        'subject.taxonomy.code' => new ExactStringQueryParameter(property: 'subject.taxonomy.code'),
        'subject.taxonomy.code[]' => new ArrayQueryParameter(property: 'subject.taxonomy.code'),
        'subject.taxonomy.family' => new ExactStringQueryParameter(property: 'subject.taxonomy.family'),
        'subject.taxonomy.family[]' => new ArrayQueryParameter(property: 'subject.taxonomy.family'),
        'subject.taxonomy.englishName' => new PartialStringQueryParameter(property: 'subject.taxonomy.englishName'),
        'subject.taxonomy.spanishName' => new UnaccentedQueryParameter(property: 'subject.taxonomy.spanishName'),
        'exists[subject.taxonomy.family]' => new ExistsQueryParameter(property: 'subject.taxonomy.family'),
        'subject.endsPreserved' => new BitmapQueryParameter(property: 'subject.endsPreserved'),
    ],
)]
class AnalysisZooBone extends BaseAnalysisJoin
{
    #[ORM\Id,
        ORM\GeneratedValue(strategy: 'SEQUENCE'),
        ORM\Column(type: 'bigint', unique: true)]
    #[SequenceGenerator(sequenceName: 'analysis_join_id_seq')]
    #[Groups([
        'analysis_join:acl:read',
        'zoo_bone_analysis:acl:read',
        'zoo_bone_analysis:export',
    ])]
    #[ApiProperty(required: true)]
    protected int $id;

    #[ORM\ManyToOne(targetEntity: Bone::class, inversedBy: 'analyses')]
    #[ORM\JoinColumn(name: 'subject_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    #[Groups([
        'zoo_bone_analysis:acl:read',
        'zoo_bone_analysis:export',
        'analysis_join:acl:read',
        'analysis_join:create',
    ])]
    #[Assert\NotBlank(groups: [
        'validation:analysis_join:create',
    ])]
    private Bone $subject;

    #[ORM\OneToOne(targetEntity: AbsDatingAnalysisZooBone::class, mappedBy: 'analysis', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[Groups([
        'zoo_bone_analysis:acl:read',
        'zoo_bone_analysis:export',
        'analysis_join:acl:read',
        'analysis_join:create',
        'analysis_join:update',
    ])]
    private ?AbsDatingAnalysisJoin $absDatingAnalysis;

    public function getSubject(): ?Bone
    {
        return $this->subject;
    }

    public function setSubject(?Bone $subject): self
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
