import type { CollectionPageConfig } from '~~/tests/e2e/pages/generic-collection.page'
import type { ItemPageConfig } from '~~/tests/e2e/pages/generic-item.page'
import { GenericCollectionPage } from '~~/tests/e2e/pages/generic-collection.page'
import { GenericItemPage } from '~~/tests/e2e/pages/generic-item.page'
import type { Page } from '@playwright/test'

export interface EntityPageConfig {
  collection: CollectionPageConfig
  item: ItemPageConfig
}

export const EntityPageConfigs = {
  Site: {
    collection: {
      path: '/data/sites/archaeology',
      apiUrl: '/api/data/archaeological_sites',
    },
    item: {
      path: '/data/sites/archaeology/[id]',
    },
  },
  SamplingSite: {
    collection: {
      path: '/data/sites/sampling',
      apiUrl: '/api/data/sampling_sites',
    },
    item: {
      path: '/data/sites/sampling/[id]',
    },
  },
  PaleoclimateSamplingSite: {
    collection: {
      path: '/data/sites/paleoclimate-sampling',
      apiUrl: '/api/data/paleoclimate_sampling_sites',
    },
    item: {
      path: '/data/sites/paleoclimate-sampling/[id]',
    },
  },
  StratigraphicUnit: {
    collection: {
      path: '/data/stratigraphic-units/archaeology',
      apiUrl: '/api/data/stratigraphic_units',
    },
    item: {
      path: '/data/stratigraphic-units/archaeology/[id]',
    },
  },
  SamplingStratigraphicUnit: {
    collection: {
      path: '/data/stratigraphic-units/sampling',
      apiUrl: '/api/data/sampling_stratigraphic_units',
    },
    item: {
      path: '/data/stratigraphic-units/sampling/[id]',
    },
  },
  Pottery: {
    collection: {
      path: '/data/potteries',
      apiUrl: '/api/data/potteries',
    },
    item: {
      path: '/data/potteries/[id]',
    },
  },
  Sample: {
    collection: {
      path: '/data/samples',
      apiUrl: '/api/data/samples',
    },
    item: {
      path: '/data/samples/[id]',
    },
  },
  SedimentCore: {
    collection: {
      path: '/data/sediment-cores',
      apiUrl: '/api/data/sediment-cores',
    },
    item: {
      path: '/data/sediment-cores/[id]',
    },
  },
  MicrostratigraphicUnit: {
    collection: {
      path: '/data/microstratigraphic-units',
      apiUrl: '/api/data/microstratigraphic_units',
    },
    item: {
      path: '/data/microstratigraphic-units/[id]',
    },
  },
  Individual: {
    collection: {
      path: '/data/individuals',
      apiUrl: '/api/data/individuals',
    },
    item: {
      path: '/data/individuals/[id]',
    },
  },
  Context: {
    collection: {
      path: '/data/contexts',
      apiUrl: '/api/data/contexts',
    },
    item: {
      path: '/data/contexts/[id]',
    },
  },
  Analysis: {
    collection: {
      path: '/data/analyses',
      apiUrl: '/api/data/analyses',
    },
    item: {
      path: '/data/analyses/[id]',
    },
  },
  AnalysisBotanyCharcoal: {
    collection: {
      path: '/data/analyses/botany/charcoals',
      apiUrl: '/api/data/analyses/botany/charcoals',
    },
    item: {
      path: '/data/analyses/botany/charcoals/[id]',
    },
  },
  AnalysisBotanySeed: {
    collection: {
      path: '/data/analyses/botany/seeds',
      apiUrl: '/api/data/analyses/botany/seeds',
    },
    item: {
      path: '/data/analyses/botany/seeds/[id]',
    },
  },
  AnalysisIndividual: {
    collection: {
      path: '/data/analyses/individuals',
      apiUrl: '/api/data/analyses/individuals',
    },
    item: {
      path: '/data/analyses/individuals/[id]',
    },
  },
  AnalysisPottery: {
    collection: {
      path: '/data/analyses/potteries',
      apiUrl: '/api/data/analyses/potteries',
    },
    item: {
      path: '/data/analyses/potteries/[id]',
    },
  },
  AnalysisSample: {
    collection: {
      path: '/data/analyses/samples',
      apiUrl: '/api/data/analyses/samples',
    },
    item: {
      path: '/data/analyses/samples/[id]',
    },
  },
  AnalysisSampleMicrostratigraphicUnit: {
    collection: {
      path: '/data/analyses/samples/microstratigraphy',
      apiUrl: '/api/data/analyses/microstratigraphic_units',
    },
    item: {
      path: '/data/analyses/samples/microstratigraphy/[id]',
    },
  },
  AnalysisSedimentCoreDepth: {
    collection: {
      path: '/data/analyses/sediment-core-depths',
      apiUrl: '/api/data/analyses/sediment_cores',
    },
    item: {
      path: '/data/analyses/sediment-core-depths/[id]',
    },
  },
  AnalysisZooBone: {
    collection: {
      path: '/data/analyses/zoo/bones',
      apiUrl: '/api/data/analyses/zoo/bones',
    },
    item: {
      path: '/data/analyses/zoo/bones/[id]',
    },
  },
  AnalysisZooTooth: {
    collection: {
      path: '/data/analyses/zoo/teeth',
      apiUrl: '/api/data/analyses/zoo/teeth',
    },
    item: {
      path: '/data/analyses/zoo/teeth/[id]',
    },
  },
  HistoryAnimal: {
    collection: {
      path: '/data/history/animals',
      apiUrl: '/api/data/vocabulary/history/animals',
    },
    item: {
      path: '/data/history/animals/[id]',
    },
  },
  HistoryPlant: {
    collection: {
      path: '/data/history/plants',
      apiUrl: '/api/data/vocabulary/history/plants',
    },
    item: {
      path: '/data/history/plants/[id]',
    },
  },
  HistoryLocation: {
    collection: {
      path: '/data/history/locations',
      apiUrl: '/api/data/vocabulary/history/locations',
    },
    item: {
      path: '/data/history/locations/[id]',
    },
  },
  HistoryWrittenSource: {
    collection: {
      path: '/data/history/written-sources',
      apiUrl: '/api/data/vocabulary/history/written_sources',
    },
    item: {
      path: '/data/history/written-sources/[id]',
    },
  },
  HistoryWrittenSourceCitedWork: {
    collection: {
      path: '/data/history/written-sources/cited-works',
      apiUrl: '/api/data/vocabulary/history/written_sources_cited_works',
    },
    item: {
      path: '/data/history/written-sources/cited-works/[id]',
    },
  },
  PaleoclimateSample: {
    collection: {
      path: '/data/paleoclimate/samples',
      apiUrl: '/api/data/paleoclimate/samples',
    },
    item: {
      path: '/data/paleoclimate/samples/[id]',
    },
  },
} as const satisfies Record<string, EntityPageConfig>

export type EntityKey = keyof typeof EntityPageConfigs

export function createGenericCollectionPage(
  page: Page,
  entityKey: EntityKey,
): GenericCollectionPage {
  return new GenericCollectionPage(
    page,
    EntityPageConfigs[entityKey].collection,
  )
}

export function createGenericItemPage(
  page: Page,
  entityKey: EntityKey,
): GenericItemPage {
  return new GenericItemPage(page, EntityPageConfigs[entityKey].item)
}
