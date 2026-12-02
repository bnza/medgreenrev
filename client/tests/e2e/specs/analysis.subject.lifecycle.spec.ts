import { test } from '@playwright/test'
import { loadFixtures } from '~~/tests/e2e/utils/api'
import {
  createGenericCollectionPage,
  createGenericItemPage,
} from '~~/tests/e2e/pages'
import {
  runBasicLifecycle,
  runAbsoluteDatingLifecycle,
  runDataValidation,
  type SubjectConfig,
} from '~~/tests/e2e/utils/analysis-subject-lifecycle.helpers'

const botanyCharcoalConfig: SubjectConfig = {
  createCollectionPom: (page) =>
    createGenericCollectionPage(page, 'AnalysisBotanyCharcoal'),
  createItemPom: (page) =>
    createGenericItemPage(page, 'AnalysisBotanyCharcoal'),
  subjectOption: /TO/,
  analysisOption: /C14/,
  nonDatingAnalysis: /AD/,
  datingAnalysis: /C14/,
  calibrationCurve: 'IntCal20',
}

const botanySeedConfig: SubjectConfig = {
  createCollectionPom: (page) =>
    createGenericCollectionPage(page, 'AnalysisBotanySeed'),
  createItemPom: (page) => createGenericItemPage(page, 'AnalysisBotanySeed'),
  subjectOption: /TO/,
  analysisOption: /C14/,
  nonDatingAnalysis: /AD/,
  datingAnalysis: /C14/,
  calibrationCurve: 'IntCal20',
}

const individualConfig: SubjectConfig = {
  createCollectionPom: (page) =>
    createGenericCollectionPage(page, 'AnalysisIndividual'),
  createItemPom: (page) => createGenericItemPage(page, 'AnalysisIndividual'),
  subjectOption: /TO/,
  analysisOption: /SEM/,
  nonDatingAnalysis: /SEM/,
  datingAnalysis: /C14/,
  calibrationCurve: 'IntCal20',
}

const potteryConfig: SubjectConfig = {
  createCollectionPom: (page) =>
    createGenericCollectionPage(page, 'AnalysisPottery'),
  createItemPom: (page) => createGenericItemPage(page, 'AnalysisPottery'),
  subjectOption: /SE/,
  analysisOption: /SEM/,
  nonDatingAnalysis: /ORA/,
  datingAnalysis: /THL/,
  calibrationCurve: 'N/D',
  validation: {
    duplicateSubjectSearch: 'SE.10',
    duplicateSubjectOption: /SE\.10\.2023/,
    duplicateAnalysisSearch: 'ME110',
    duplicateAnalysisOption: /SEM/,
    fixAnalysisOption: { index: 0, name: /XRF/ },
  },
}

const sampleConfig: SubjectConfig = {
  createCollectionPom: (page) =>
    createGenericCollectionPage(page, 'AnalysisSample'),
  createItemPom: (page) => createGenericItemPage(page, 'AnalysisSample'),
  subjectOption: /TO/,
  analysisOption: /OSL/,
  nonDatingAnalysis: /XRF/,
  datingAnalysis: /OSL/,
  calibrationCurve: 'N/D',
}

const sedimentCoreDepthConfig: SubjectConfig = {
  createCollectionPom: (page) =>
    createGenericCollectionPage(page, 'AnalysisSedimentCoreDepth'),
  createItemPom: (page) =>
    createGenericItemPage(page, 'AnalysisSedimentCoreDepth'),
  subjectOption: /SC3/,
  analysisOption: /OSL/,
  nonDatingAnalysis: /XRF/,
  datingAnalysis: /OSL/,
  calibrationCurve: 'N/D',
}

const zooBoneConfig: SubjectConfig = {
  createCollectionPom: (page) =>
    createGenericCollectionPage(page, 'AnalysisZooBone'),
  createItemPom: (page) => createGenericItemPage(page, 'AnalysisZooBone'),
  subjectOption: /CA/,
  analysisOption: /ADN/,
  nonDatingAnalysis: /ADN/,
  datingAnalysis: /C14/,
  calibrationCurve: 'IntCal20',
}

const zooToothConfig: SubjectConfig = {
  createCollectionPom: (page) =>
    createGenericCollectionPage(page, 'AnalysisZooTooth'),
  createItemPom: (page) => createGenericItemPage(page, 'AnalysisZooTooth'),
  subjectOption: /CA/,
  analysisOption: /ADN/,
  nonDatingAnalysis: /ADN/,
  datingAnalysis: /C14/,
  calibrationCurve: 'IntCal20',
}

test.beforeEach(async () => {
  loadFixtures()
})

test.describe('Analysis subject join', () => {
  test.describe('Botany Charcoal', () => {
    test.describe('Material analyst user', () => {
      test.use({ storageState: 'playwright/.auth/mat.json' })
      test('Basic lifecycle works as expected', async ({ page }) => {
        await runBasicLifecycle(botanyCharcoalConfig, page)
      })
      test('Absolute dating lifecycle works as expected', async ({ page }) => {
        await runAbsoluteDatingLifecycle(botanyCharcoalConfig, page)
      })
      // TODO: enable when validation config is filled
      // test('Data validation', async ({ page }) => {
      //   await runDataValidation(botanyCharcoalConfig, page)
      // })
    })
  })

  test.describe('Botany Seed', () => {
    test.describe('Archaeobotanist user', () => {
      test.use({ storageState: 'playwright/.auth/bot.json' })
      test('Basic lifecycle works as expected', async ({ page }) => {
        await runBasicLifecycle(botanySeedConfig, page)
      })
      test('Absolute dating lifecycle works as expected', async ({ page }) => {
        await runAbsoluteDatingLifecycle(botanySeedConfig, page)
      })
      // TODO: enable when validation config is filled
      // test('Data validation', async ({ page }) => {
      //   await runDataValidation(botanySeedConfig, page)
      // })
    })
  })

  test.describe('Individual', () => {
    test.describe('Anthropologist user', () => {
      test.use({ storageState: 'playwright/.auth/ant.json' })
      test('Basic lifecycle works as expected', async ({ page }) => {
        await runBasicLifecycle(individualConfig, page)
      })
      test('Absolute dating lifecycle works as expected', async ({ page }) => {
        await runAbsoluteDatingLifecycle(individualConfig, page)
      })
      // TODO: enable when validation config is filled
      // test('Data validation', async ({ page }) => {
      //   await runDataValidation(individualConfig, page)
      // })
    })
  })

  test.describe('Pottery', () => {
    test.describe('Ceramic specialist user', () => {
      test.use({ storageState: 'playwright/.auth/pot.json' })
      test('Basic lifecycle works as expected', async ({ page }) => {
        await runBasicLifecycle(potteryConfig, page)
      })
      test('Absolute dating lifecycle works as expected', async ({ page }) => {
        await runAbsoluteDatingLifecycle(potteryConfig, page)
      })
      test('Data validation', async ({ page }) => {
        await runDataValidation(potteryConfig, page)
      })
    })
  })

  test.describe('Sample', () => {
    test.describe('Archaeobotanist user', () => {
      test.use({ storageState: 'playwright/.auth/bot.json' })
      test('Basic lifecycle works as expected', async ({ page }) => {
        await runBasicLifecycle(sampleConfig, page)
      })
      test('Absolute dating lifecycle works as expected', async ({ page }) => {
        await runAbsoluteDatingLifecycle(sampleConfig, page)
      })
      // TODO: enable when validation config is filled
      // test('Data validation', async ({ page }) => {
      //   await runDataValidation(sampleConfig, page)
      // })
    })
  })

  test.describe('Sediment Core Depth', () => {
    test.describe('Geoarchaeologist user', () => {
      test.use({ storageState: 'playwright/.auth/geo.json' })
      test('Basic lifecycle works as expected', async ({ page }) => {
        await runBasicLifecycle(sedimentCoreDepthConfig, page)
      })
      test('Absolute dating lifecycle works as expected', async ({ page }) => {
        await runAbsoluteDatingLifecycle(sedimentCoreDepthConfig, page)
      })
      // TODO: enable when validation config is filled
      // test('Data validation', async ({ page }) => {
      //   await runDataValidation(sedimentCoreDepthConfig, page)
      // })
    })
  })

  test.describe('Zoo Bone', () => {
    test.describe('Zooarchaeologist user', () => {
      test.use({ storageState: 'playwright/.auth/zoo.json' })
      test('Basic lifecycle works as expected', async ({ page }) => {
        await runBasicLifecycle(zooBoneConfig, page)
      })
      test('Absolute dating lifecycle works as expected', async ({ page }) => {
        await runAbsoluteDatingLifecycle(zooBoneConfig, page)
      })
      // TODO: enable when validation config is filled
      // test('Data validation', async ({ page }) => {
      //   await runDataValidation(zooBoneConfig, page)
      // })
    })
  })

  test.describe('Zoo Tooth', () => {
    test.describe('Zooarchaeologist user', () => {
      test.use({ storageState: 'playwright/.auth/zoo.json' })
      test('Basic lifecycle works as expected', async ({ page }) => {
        await runBasicLifecycle(zooToothConfig, page)
      })
      test('Absolute dating lifecycle works as expected', async ({ page }) => {
        await runAbsoluteDatingLifecycle(zooToothConfig, page)
      })
      // TODO: enable when validation config is filled
      // test('Data validation', async ({ page }) => {
      //   await runDataValidation(zooToothConfig, page)
      // })
    })
  })
})
