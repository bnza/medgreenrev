<?php

namespace App\Entity\Data\Join\Analysis;

use ApiPlatform\Metadata\ApiProperty;
use App\Entity\Data\Analysis;
use App\Entity\Data\Join\SedimentCoreDepth;
use App\Entity\Data\SamplingSite;
use App\Entity\Data\SamplingStratigraphicUnit;
use App\Entity\Data\SedimentCore;
use App\Entity\Vocabulary\Analysis\Type as AnalysisType;
use App\Entity\Vocabulary\Botany\Taxonomy;
use App\Metadata\Attribute\ApiAnalysisJoinResource;
use App\Metadata\QueryParameter\ArrayQueryParameter;
use App\Metadata\QueryParameter\BooleanQueryParameter;
use App\Metadata\QueryParameter\DecimalRangeQueryParameter;
use App\Metadata\QueryParameter\ExactStringQueryParameter;
use App\Metadata\QueryParameter\ExistsQueryParameter;
use App\Metadata\QueryParameter\IntegerExactQueryParameter;
use App\Metadata\QueryParameter\IntegerRangeQueryParameter;
use App\Metadata\QueryParameter\IriQueryParameter;
use App\Metadata\QueryParameter\PartialStringQueryParameter;
use App\Metadata\QueryParameter\PartialUnaccentedQueryParameter;
use App\Metadata\QueryParameter\RequestedOrderQueryParameter;
use App\Metadata\QueryParameter\UnaccentedQueryParameter;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\Mapping\SequenceGenerator;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'analysis_sediment_core_depths_botany')]
#[ORM\AssociationOverrides([
    new ORM\AssociationOverride(
        name: 'analysis',
        inversedBy: 'subjectSedimentCoreDepthBotany'
    ),
])]
#[ApiAnalysisJoinResource(
    subjectClass: SedimentCoreDepth::class,
    templateParentResourceName: 'botany',
    itemNormalizationGroups: ['sediment_core_depth_botany_analysis:acl:read', 'sediment_core_depth:acl:read'],
    templateParentCategoryName: 'sediment_core_depths',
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
        // ------ stratigraphicUnit subresource (prefix: `subject.stratigraphicUnit`)
        'exists[subject.stratigraphicUnit.chronologyLower]' => new ExistsQueryParameter(property: 'subject.stratigraphicUnit.chronologyLower'),
        'exists[subject.stratigraphicUnit.chronologyUpper]' => new ExistsQueryParameter(property: 'subject.stratigraphicUnit.chronologyUpper'),
        'exists[subject.stratigraphicUnit.description]' => new ExistsQueryParameter(property: 'subject.stratigraphicUnit.description'),
        'exists[subject.stratigraphicUnit.interpretation]' => new ExistsQueryParameter(property: 'subject.stratigraphicUnit.interpretation'),
        'subject.stratigraphicUnit.chronologyLower' => new IntegerRangeQueryParameter(property: 'subject.stratigraphicUnit.chronologyLower'),
        'subject.stratigraphicUnit.chronologyLower[]' => new ArrayQueryParameter(property: 'subject.stratigraphicUnit.chronologyLower', itemsSchema: ['type' => 'integer']),
        'subject.stratigraphicUnit.chronologyUpper' => new IntegerRangeQueryParameter(property: 'subject.stratigraphicUnit.chronologyUpper'),
        'subject.stratigraphicUnit.chronologyUpper[]' => new ArrayQueryParameter(property: 'subject.stratigraphicUnit.chronologyUpper', itemsSchema: ['type' => 'integer']),
        'subject.stratigraphicUnit.description' => new UnaccentedQueryParameter(property: 'subject.stratigraphicUnit.description'),
        'subject.stratigraphicUnit.interpretation' => new UnaccentedQueryParameter(property: 'subject.stratigraphicUnit.interpretation'),
        'subject.stratigraphicUnit.number' => new IntegerRangeQueryParameter(property: 'subject.stratigraphicUnit.number'),
        'subject.stratigraphicUnit.number[]' => new ArrayQueryParameter(property: 'subject.stratigraphicUnit.number', itemsSchema: ['type' => 'integer']),
        'subject.stratigraphicUnit.site' => new IriQueryParameter(property: 'subject.stratigraphicUnit.site', targetClass: SamplingSite::class),
        'subject.stratigraphicUnit.site[]' => new ArrayQueryParameter(property: 'subject.stratigraphicUnit.site'),
        // ------
        'order[subject.codeView.code]' => new RequestedOrderQueryParameter(property: 'subject.codeView.code'),
        'order[subject.stratigraphicUnit.site.code]' => new RequestedOrderQueryParameter(property: 'subject.stratigraphicUnit.site.code'),
        'subject.sedimentCore' => new IriQueryParameter(property: 'subject.sedimentCore', targetClass: SedimentCore::class),
        'subject.sedimentCore[]' => new ArrayQueryParameter(property: 'subject.sedimentCore'),
        'subject.sedimentCore.site' => new IriQueryParameter(property: 'subject.sedimentCore.site', targetClass: SamplingSite::class),
        'subject.sedimentCore.site[]' => new ArrayQueryParameter(property: 'subject.sedimentCore.site'),
        'subject.stratigraphicUnit' => new IriQueryParameter(property: 'subject.stratigraphicUnit', targetClass: SamplingStratigraphicUnit::class),
        'subject.stratigraphicUnit[]' => new ArrayQueryParameter(property: 'subject.stratigraphicUnit'),
        'taxonomies.taxonomy' => new IriQueryParameter(property: 'taxonomies.taxonomy', targetClass: Taxonomy::class),
        'taxonomies.taxonomy[]' => new ArrayQueryParameter(property: 'taxonomies.taxonomy'),
        'taxonomies.taxonomy.flat.classId' => new IntegerExactQueryParameter(property: 'taxonomies.taxonomy.flat.classId'),
        'taxonomies.taxonomy.flat.classId[]' => new ArrayQueryParameter(property: 'taxonomies.taxonomy.flat.classId', itemsSchema: ['type' => 'integer']),
        'taxonomies.taxonomy.flat.familyId' => new IntegerExactQueryParameter(property: 'taxonomies.taxonomy.flat.familyId'),
        'taxonomies.taxonomy.flat.familyId[]' => new ArrayQueryParameter(property: 'taxonomies.taxonomy.flat.familyId', itemsSchema: ['type' => 'integer']),
        'taxonomies.taxonomy.flat.genusId' => new IntegerExactQueryParameter(property: 'taxonomies.taxonomy.flat.genusId'),
        'taxonomies.taxonomy.flat.genusId[]' => new ArrayQueryParameter(property: 'taxonomies.taxonomy.flat.genusId', itemsSchema: ['type' => 'integer']),
        'subject.depthMin' => new DecimalRangeQueryParameter(property: 'subject.depthMin'),
        'subject.depthMax' => new DecimalRangeQueryParameter(property: 'subject.depthMax'),
        'subject.depthMin[]' => new ArrayQueryParameter(property: 'subject.depthMin', itemsSchema: ['type' => 'number']),
        'subject.depthMax[]' => new ArrayQueryParameter(property: 'subject.depthMax', itemsSchema: ['type' => 'number']),
        'subject.sedimentCore.number' => new IntegerRangeQueryParameter(property: 'subject.sedimentCore.number'),
        'subject.sedimentCore.number[]' => new ArrayQueryParameter(property: 'subject.sedimentCore.number', itemsSchema: ['type' => 'integer']),
        'subject.sedimentCore.year' => new IntegerRangeQueryParameter(property: 'subject.sedimentCore.year'),
        'subject.sedimentCore.year[]' => new ArrayQueryParameter(property: 'subject.sedimentCore.year', itemsSchema: ['type' => 'integer']),
        'exists[taxonomies]' => new ExistsQueryParameter(property: 'taxonomies'),
        'subject.notes' => new UnaccentedQueryParameter(property: 'subject.notes'),
        'subject.pollen' => new BooleanQueryParameter(property: 'subject.pollen'),
        'subject.geochemistry' => new BooleanQueryParameter(property: 'subject.geochemistry'),
        'subject.sedimentaryDna' => new BooleanQueryParameter(property: 'subject.sedimentaryDna'),
        'subject.phytoliths' => new BooleanQueryParameter(property: 'subject.phytoliths'),
        'subject.organicChemistry' => new BooleanQueryParameter(property: 'subject.organicChemistry'),
        'subject.plantMacroRemains' => new BooleanQueryParameter(property: 'subject.plantMacroRemains'),
        'subject.oslDating' => new BooleanQueryParameter(property: 'subject.oslDating'),
        'subject.microCharcoal' => new BooleanQueryParameter(property: 'subject.microCharcoal'),
    ],
)]
class AnalysisSedimentCoreDepthBotany extends BaseAnalysisJoin
{
    #[ORM\Id, ORM\GeneratedValue(strategy: 'SEQUENCE'), ORM\Column(type: 'bigint', unique: true)]
    #[SequenceGenerator(sequenceName: 'analysis_join_id_seq')]
    #[Groups([
        'sediment_core_depth_botany_analysis:acl:read',
        'sediment_core_depth_botany_analysis:export',
    ])]
    #[ApiProperty(required: true)]
    protected int $id;

    #[ORM\ManyToOne(targetEntity: SedimentCoreDepth::class, inversedBy: 'botanyAnalyses')]
    #[ORM\JoinColumn(name: 'subject_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    #[Groups([
        'analysis_join:acl:read',
        'analysis_join:create',
        'sediment_core_depth_botany_analysis:acl:read',
        'sediment_core_depth_botany_analysis:export',
    ])]
    #[Assert\NotBlank(groups: ['validation:analysis_join:create'])]
    private ?SedimentCoreDepth $subject = null;

    /** @var Collection<AnalysisSedimentCoreDepthBotanyTaxonomy> */
    #[ORM\OneToMany(targetEntity: AnalysisSedimentCoreDepthBotanyTaxonomy::class, mappedBy: 'analysis', cascade: ['remove'])]
    private Collection $taxonomies;

    public function getSubject(): ?SedimentCoreDepth
    {
        return $this->subject;
    }

    public function setSubject(?SedimentCoreDepth $subject): self
    {
        $this->subject = $subject;

        return $this;
    }

    public function getTaxonomies(): Collection
    {
        return $this->taxonomies;
    }

    public static function getPermittedAnalysisTypes(): array
    {
        return array_keys(
            array_filter(
                Analysis::TYPES,
                fn ($type) => in_array($type, [Analysis::TYPE_SDNA, Analysis::TYPE_POL, Analysis::TYPE_PHY]),
                ARRAY_FILTER_USE_KEY
            )
        );
    }
}
